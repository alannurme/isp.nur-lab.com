<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class CmsLanding extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $request = $this->request;

        $msg = null;
        $error = null;

        // Export Features Action
        if ($request->getGet('action') === 'export_features') {
            $feats = $db->query("SELECT icon, title, description, sort_order FROM landing_features ORDER BY sort_order ASC, id DESC")->getResultArray();
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="landing_features_' . date('Ymd_His') . '.json"');
            echo json_encode($feats, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            exit;
        }

        // Export Testimonials Action
        if ($request->getGet('action') === 'export_testimonials') {
            $tests = $db->query("SELECT name, designation, quote, sort_order FROM landing_testimonials ORDER BY sort_order ASC, id DESC")->getResultArray();
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="landing_testimonials_' . date('Ymd_His') . '.json"');
            echo json_encode($tests, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            exit;
        }

        $active_tab = $request->getPost('tab') ?? $request->getGet('tab') ?? 'landing';

        // Auto-create CMS tables
        try {
            $db->query("CREATE TABLE IF NOT EXISTS landing_hero_slides (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                subtitle TEXT DEFAULT NULL,
                image_path VARCHAR(255) DEFAULT NULL,
                cta_text VARCHAR(100) DEFAULT 'View Pricing & Plans',
                cta_url VARCHAR(255) DEFAULT '#pricing',
                video_url VARCHAR(255) DEFAULT NULL,
                sort_order INT DEFAULT 0,
                seo_title VARCHAR(255) DEFAULT NULL,
                seo_description TEXT DEFAULT NULL,
                seo_keywords TEXT DEFAULT NULL,
                img_pos_x INT DEFAULT 50,
                img_pos_y INT DEFAULT 50,
                img_scale INT DEFAULT 100,
                layout_json TEXT DEFAULT NULL,
                badge_text VARCHAR(255) DEFAULT '🏆 Premium ISP Automation',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $db->query("CREATE TABLE IF NOT EXISTS landing_demo_slides (
                id INT AUTO_INCREMENT PRIMARY KEY,
                image_path VARCHAR(255) NOT NULL,
                title VARCHAR(255) DEFAULT NULL,
                sort_order INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $db->query("CREATE TABLE IF NOT EXISTS landing_testimonials (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(255) NOT NULL,
                designation VARCHAR(255) NOT NULL,
                quote TEXT NOT NULL,
                sort_order INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $db->query("CREATE TABLE IF NOT EXISTS landing_faqs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                question VARCHAR(255) NOT NULL,
                answer TEXT NOT NULL,
                sort_order INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $db->query("CREATE TABLE IF NOT EXISTS landing_features (
                id INT AUTO_INCREMENT PRIMARY KEY,
                icon VARCHAR(100) NOT NULL,
                title VARCHAR(255) NOT NULL,
                description TEXT NOT NULL,
                sort_order INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $db->query("CREATE TABLE IF NOT EXISTS landing_services (
                id INT AUTO_INCREMENT PRIMARY KEY,
                title VARCHAR(255) NOT NULL,
                price VARCHAR(50) NOT NULL,
                period VARCHAR(50) DEFAULT 'monthly',
                tagline VARCHAR(255) NULL,
                icon VARCHAR(100) NULL,
                features TEXT NULL,
                sort_order INT DEFAULT 0,
                button_color VARCHAR(50) DEFAULT '#6366f1',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
        } catch (\Throwable $e) {}

        // Handle POST Requests
        if ($request->getMethod() === 'post') {
            if ($active_tab === 'testimonials') {
                if ($request->getPost('add_testimonial') !== null) {
                    $db->query("INSERT INTO landing_testimonials (name, designation, quote, sort_order) VALUES (?, ?, ?, ?)", [
                        $request->getPost('name'),
                        $request->getPost('designation'),
                        $request->getPost('quote'),
                        (int)($request->getPost('sort_order') ?? 0)
                    ]);
                    clear_landing_cache();
                    return redirect()->to('admin/cms/landing?tab=testimonials')->with('msg', "Testimonial added successfully!");
                } elseif ($request->getPost('edit_testimonial') !== null) {
                    $db->query("UPDATE landing_testimonials SET name = ?, designation = ?, quote = ?, sort_order = ? WHERE id = ?", [
                        $request->getPost('name'),
                        $request->getPost('designation'),
                        $request->getPost('quote'),
                        (int)($request->getPost('sort_order') ?? 0),
                        (int)$request->getPost('testimonial_id')
                    ]);
                    clear_landing_cache();
                    return redirect()->to('admin/cms/landing?tab=testimonials')->with('msg', "Testimonial updated successfully!");
                } elseif ($request->getPost('delete_testimonial') !== null) {
                    $db->query("DELETE FROM landing_testimonials WHERE id = ?", [(int)$request->getPost('testimonial_id')]);
                    return redirect()->to('admin/cms/landing?tab=testimonials')->with('msg', "Testimonial deleted!");
                } elseif ($request->getPost('import_testimonials') !== null) {
                    $file = $request->getFile('import_file');
                    if ($file && $file->isValid() && !$file->hasMoved()) {
                        $content = file_get_contents($file->getTempName());
                        $data = json_decode($content, true);
                        if (is_array($data)) {
                            if ($request->getPost('clear_existing') == '1') {
                                $db->query("DELETE FROM landing_testimonials");
                            }
                            $count = 0;
                            foreach ($data as $test) {
                                if (isset($test['name'], $test['designation'], $test['quote'])) {
                                    $db->query("INSERT INTO landing_testimonials (name, designation, quote, sort_order) VALUES (?, ?, ?, ?)", [
                                        $test['name'],
                                        $test['designation'],
                                        $test['quote'],
                                        (int)($test['sort_order'] ?? 0)
                                    ]);
                                    $count++;
                                }
                            }
                            return redirect()->to('admin/cms/landing?tab=testimonials')->with('msg', "Successfully imported $count testimonials!");
                        } else {
                            return redirect()->to('admin/cms/landing?tab=testimonials')->with('error', "Invalid JSON file format.");
                        }
                    } else {
                        return redirect()->to('admin/cms/landing?tab=testimonials')->with('error', "Please upload a valid JSON file.");
                    }
                }
            } elseif ($active_tab === 'hero_slides') {
                $enable_cta   = $request->getPost('enable_cta') !== null;
                $enable_video = $request->getPost('enable_video') !== null;
                $cta_text     = $enable_cta ? ($request->getPost('cta_text') ?: 'View Pricing & Plans') : '';
                $cta_url      = $enable_cta ? ($request->getPost('cta_url') ?: '#pricing') : '';
                $video_url    = $enable_video ? ($request->getPost('video_url') ?: null) : null;

                if ($request->getPost('add_hero_slide') !== null) {
                    $image_path = null;
                    $file = $request->getFile('image');
                    if ($file && $file->isValid() && !$file->hasMoved()) {
                        $newName = 'hero_' . time() . '_' . $file->getRandomName();
                        $file->move(FCPATH . 'uploads', $newName);
                        @copy(FCPATH . 'uploads/' . $newName, ROOTPATH . 'uploads/' . $newName);
                        $image_path = 'uploads/' . $newName;
                    }

                    $db->query("INSERT INTO landing_hero_slides (title, subtitle, image_path, cta_text, cta_url, video_url, sort_order, seo_title, seo_description, seo_keywords, img_pos_x, img_pos_y, img_scale, layout_json, badge_text) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [
                        $request->getPost('title'),
                        $request->getPost('subtitle'),
                        $image_path,
                        $cta_text,
                        $cta_url,
                        $video_url,
                        (int)($request->getPost('sort_order') ?? 0),
                        $request->getPost('seo_title') ?: null,
                        $request->getPost('seo_description') ?: null,
                        $request->getPost('seo_keywords') ?: null,
                        (int)($request->getPost('img_pos_x') ?? 50),
                        (int)($request->getPost('img_pos_y') ?? 50),
                        (int)($request->getPost('img_scale') ?? 100),
                        $request->getPost('layout_json') ?: null,
                        $request->getPost('badge_text') ?: '🏆 Premium ISP Automation'
                    ]);
                    clear_landing_cache();
                    return redirect()->to('admin/cms/landing?tab=hero_slides')->with('msg', "Hero slide added successfully!");
                } elseif ($request->getPost('edit_hero_slide') !== null) {
                    $slide_id = (int)$request->getPost('slide_id');
                    $file = $request->getFile('image');
                    $image_path = null;

                    if ($file && $file->isValid() && !$file->hasMoved()) {
                        $newName = 'hero_' . time() . '_' . $file->getRandomName();
                        $file->move(FCPATH . 'uploads', $newName);
                        @copy(FCPATH . 'uploads/' . $newName, ROOTPATH . 'uploads/' . $newName);
                        $image_path = 'uploads/' . $newName;
                    }

                    $remove_image = $request->getPost('remove_image') == '1';

                    if ($remove_image) {
                        $db->query("UPDATE landing_hero_slides SET title = ?, subtitle = ?, image_path = NULL, cta_text = ?, cta_url = ?, video_url = ?, sort_order = ?, seo_title = ?, seo_description = ?, seo_keywords = ?, img_pos_x = ?, img_pos_y = ?, img_scale = ?, layout_json = ?, badge_text = ? WHERE id = ?", [
                            $request->getPost('title'), $request->getPost('subtitle'),
                            $cta_text, $cta_url, $video_url,
                            (int)$request->getPost('sort_order'),
                            $request->getPost('seo_title') ?: null, $request->getPost('seo_description') ?: null, $request->getPost('seo_keywords') ?: null,
                            (int)($request->getPost('img_pos_x') ?? 50), (int)($request->getPost('img_pos_y') ?? 50), (int)($request->getPost('img_scale') ?? 100),
                            $request->getPost('layout_json') ?: null,
                            $request->getPost('badge_text') ?: '🏆 Premium ISP Automation',
                            $slide_id
                        ]);
                    } elseif ($image_path !== null) {
                        $db->query("UPDATE landing_hero_slides SET title = ?, subtitle = ?, image_path = ?, cta_text = ?, cta_url = ?, video_url = ?, sort_order = ?, seo_title = ?, seo_description = ?, seo_keywords = ?, img_pos_x = ?, img_pos_y = ?, img_scale = ?, layout_json = ?, badge_text = ? WHERE id = ?", [
                            $request->getPost('title'), $request->getPost('subtitle'), $image_path,
                            $cta_text, $cta_url, $video_url,
                            (int)$request->getPost('sort_order'),
                            $request->getPost('seo_title') ?: null, $request->getPost('seo_description') ?: null, $request->getPost('seo_keywords') ?: null,
                            (int)($request->getPost('img_pos_x') ?? 50), (int)($request->getPost('img_pos_y') ?? 50), (int)($request->getPost('img_scale') ?? 100),
                            $request->getPost('layout_json') ?: null,
                            $request->getPost('badge_text') ?: '🏆 Premium ISP Automation',
                            $slide_id
                        ]);
                    } else {
                        $db->query("UPDATE landing_hero_slides SET title = ?, subtitle = ?, cta_text = ?, cta_url = ?, video_url = ?, sort_order = ?, seo_title = ?, seo_description = ?, seo_keywords = ?, img_pos_x = ?, img_pos_y = ?, img_scale = ?, layout_json = ?, badge_text = ? WHERE id = ?", [
                            $request->getPost('title'), $request->getPost('subtitle'),
                            $cta_text, $cta_url, $video_url,
                            (int)$request->getPost('sort_order'),
                            $request->getPost('seo_title') ?: null, $request->getPost('seo_description') ?: null, $request->getPost('seo_keywords') ?: null,
                            (int)($request->getPost('img_pos_x') ?? 50), (int)($request->getPost('img_pos_y') ?? 50), (int)($request->getPost('img_scale') ?? 100),
                            $request->getPost('layout_json') ?: null,
                            $request->getPost('badge_text') ?: '🏆 Premium ISP Automation',
                            $slide_id
                        ]);
                    }
                    clear_landing_cache();
                    return redirect()->to('admin/cms/landing?tab=hero_slides')->with('msg', "Hero slide updated successfully!");
                } elseif ($request->getPost('delete_hero_slide') !== null) {
                    $db->query("DELETE FROM landing_hero_slides WHERE id = ?", [(int)$request->getPost('slide_id')]);
                    return redirect()->to('admin/cms/landing?tab=hero_slides')->with('msg', "Hero slide deleted!");
                }
            } elseif ($active_tab === 'landing') {
                if ($request->getPost('save_landing') !== null) {
                    $landing_keys = ['hero_title', 'hero_subtitle', 'hero_cta_text', 'landing_primary_color', 'landing_logo_url'];
                    foreach ($landing_keys as $key) {
                        $val = $request->getPost($key);
                        if ($val !== null) {
                            $chk = $db->table('settings')->where('setting_key', $key)->get()->getRowArray();
                            if ($chk) {
                                $db->table('settings')->where('setting_key', $key)->update(['setting_value' => $val]);
                            } else {
                                $db->table('settings')->insert(['setting_key' => $key, 'setting_value' => $val]);
                            }
                        }
                    }
                    clear_landing_cache();
                    return redirect()->to('admin/cms/landing?tab=landing')->with('msg', "Landing page settings updated successfully!");
                }
            } elseif ($active_tab === 'seo') {
                if ($request->getPost('save_seo') !== null) {
                    $seo_keys = ['seo_home_title', 'seo_home_description', 'seo_home_keywords'];
                    foreach ($seo_keys as $key) {
                        $val = $request->getPost($key);
                        if ($val !== null) {
                            $chk = $db->table('settings')->where('setting_key', $key)->get()->getRowArray();
                            if ($chk) {
                                $db->table('settings')->where('setting_key', $key)->update(['setting_value' => $val]);
                            } else {
                                $db->table('settings')->insert(['setting_key' => $key, 'setting_value' => $val]);
                            }
                        }
                    }
                    clear_landing_cache();
                    return redirect()->to('admin/cms/landing?tab=seo')->with('msg', "Homepage SEO Settings updated successfully!");
                }
            } elseif ($active_tab === 'footer') {
                if ($request->getPost('save_footer') !== null) {
                    $footer_keys = ['site_name', 'about_content', 'contact_phone', 'contact_email', 'contact_address', 'office_hours', 'social_facebook', 'social_twitter', 'social_instagram'];
                    foreach ($footer_keys as $key) {
                        $val = $request->getPost($key);
                        if ($val !== null) {
                            $chk = $db->table('settings')->where('setting_key', $key)->get()->getRowArray();
                            if ($chk) {
                                $db->table('settings')->where('setting_key', $key)->update(['setting_value' => $val]);
                            } else {
                                $db->table('settings')->insert(['setting_key' => $key, 'setting_value' => $val]);
                            }
                        }
                    }
                    clear_landing_cache();
                    return redirect()->to('admin/cms/landing?tab=footer')->with('msg', "Footer settings updated!");
                }
            } elseif ($active_tab === 'faqs') {
                if ($request->getPost('add_faq') !== null) {
                    $db->query("INSERT INTO landing_faqs (question, answer, sort_order) VALUES (?, ?, ?)", [
                        $request->getPost('question'),
                        $request->getPost('answer'),
                        (int)($request->getPost('sort_order') ?? 0)
                    ]);
                    clear_landing_cache();
                    return redirect()->to('admin/cms/landing?tab=faqs')->with('msg', "FAQ added successfully!");
                } elseif ($request->getPost('delete_faq') !== null) {
                    $db->query("DELETE FROM landing_faqs WHERE id = ?", [(int)$request->getPost('faq_id')]);
                    return redirect()->to('admin/cms/landing?tab=faqs')->with('msg', "FAQ deleted!");
                }
            } elseif ($active_tab === 'features') {
                if ($request->getPost('add_feature') !== null) {
                    $db->query("INSERT INTO landing_features (icon, title, description, sort_order) VALUES (?, ?, ?, ?)", [
                        $request->getPost('icon'),
                        $request->getPost('title'),
                        $request->getPost('description'),
                        (int)($request->getPost('sort_order') ?? 0)
                    ]);
                    clear_landing_cache();
                    return redirect()->to('admin/cms/landing?tab=features')->with('msg', "Feature added successfully!");
                } elseif ($request->getPost('delete_feature') !== null) {
                    $db->query("DELETE FROM landing_features WHERE id = ?", [(int)$request->getPost('feature_id')]);
                    return redirect()->to('admin/cms/landing?tab=features')->with('msg', "Feature deleted!");
                } elseif ($request->getPost('import_features') !== null) {
                    $file = $request->getFile('import_file');
                    if ($file && $file->isValid() && !$file->hasMoved()) {
                        $content = file_get_contents($file->getTempName());
                        $data = json_decode($content, true);
                        if (is_array($data)) {
                            if ($request->getPost('clear_existing') == '1') {
                                $db->query("DELETE FROM landing_features");
                            }
                            $count = 0;
                            foreach ($data as $feat) {
                                if (isset($feat['icon'], $feat['title'], $feat['description'])) {
                                    $db->query("INSERT INTO landing_features (icon, title, description, sort_order) VALUES (?, ?, ?, ?)", [
                                        $feat['icon'],
                                        $feat['title'],
                                        $feat['description'],
                                        (int)($feat['sort_order'] ?? 0)
                                    ]);
                                    $count++;
                                }
                            }
                            return redirect()->to('admin/cms/landing?tab=features')->with('msg', "Successfully imported $count features!");
                        } else {
                            return redirect()->to('admin/cms/landing?tab=features')->with('error', "Invalid JSON file format.");
                        }
                    } else {
                        return redirect()->to('admin/cms/landing?tab=features')->with('error', "Please upload a valid JSON file.");
                    }
                }
            } elseif ($active_tab === 'services') {
                if ($request->getPost('add_service') !== null) {
                    $db->query("INSERT INTO landing_services (title, price, period, tagline, icon, features, sort_order, button_color) VALUES (?, ?, ?, ?, ?, ?, ?, ?)", [
                        $request->getPost('title'),
                        $request->getPost('price'),
                        $request->getPost('period'),
                        $request->getPost('tagline'),
                        $request->getPost('icon'),
                        $request->getPost('features'),
                        (int)($request->getPost('sort_order') ?? 0),
                        $request->getPost('button_color')
                    ]);
                    return redirect()->to('admin/cms/landing?tab=services')->with('msg', "Service package added!");
                } elseif ($request->getPost('edit_service') !== null) {
                    $db->query("UPDATE landing_services SET title=?, price=?, period=?, tagline=?, icon=?, features=?, sort_order=?, button_color=? WHERE id=?", [
                        $request->getPost('title'),
                        $request->getPost('price'),
                        $request->getPost('period'),
                        $request->getPost('tagline'),
                        $request->getPost('icon'),
                        $request->getPost('features'),
                        (int)($request->getPost('sort_order') ?? 0),
                        $request->getPost('button_color'),
                        (int)$request->getPost('service_id')
                    ]);
                    clear_landing_cache();
                    return redirect()->to('admin/cms/landing?tab=services')->with('msg', "Service package updated!");
                } elseif ($request->getPost('delete_service') !== null) {
                    $db->query("DELETE FROM landing_services WHERE id = ?", [(int)$request->getPost('service_id')]);
                    return redirect()->to('admin/cms/landing?tab=services')->with('msg', "Service package removed!");
                }
            }
        }

        // Fetch all data
        $settings = [];
        try {
            $settings_rows = $db->table('settings')->get()->getResultArray();
            foreach ($settings_rows as $row) {
                if (isset($row['setting_key'])) {
                    $settings[$row['setting_key']] = $row['setting_value'];
                }
            }
        } catch (\Throwable $e) {}

        $faqs = [];
        try { $faqs = $db->query("SELECT * FROM landing_faqs ORDER BY sort_order ASC, id DESC")->getResultArray(); } catch (\Throwable $e) {}

        $features = [];
        try { $features = $db->query("SELECT * FROM landing_features ORDER BY sort_order ASC, id DESC")->getResultArray(); } catch (\Throwable $e) {}

        $services = [];
        try { $services = $db->query("SELECT * FROM landing_services ORDER BY sort_order ASC, id DESC")->getResultArray(); } catch (\Throwable $e) {}

        $demo_slides = [];
        try { $demo_slides = $db->query("SELECT * FROM landing_demo_slides ORDER BY sort_order ASC, id DESC")->getResultArray(); } catch (\Throwable $e) {}

        $testimonials = [];
        try { $testimonials = $db->query("SELECT * FROM landing_testimonials ORDER BY sort_order ASC, id DESC")->getResultArray(); } catch (\Throwable $e) {}

        $hero_slides = [];
        try { $hero_slides = $db->query("SELECT * FROM landing_hero_slides ORDER BY sort_order ASC, id DESC")->getResultArray(); } catch (\Throwable $e) {}

        $data = [
            'settings'     => $settings,
            'active_tab'   => $active_tab,
            'faqs'         => $faqs,
            'features'     => $features,
            'services'     => $services,
            'demo_slides'  => $demo_slides,
            'testimonials' => $testimonials,
            'hero_slides'  => $hero_slides,
            'msg'          => $msg ?? session()->getFlashdata('msg'),
            'error'        => $error ?? session()->getFlashdata('error'),
        ];

        return view('admin/cms_landing/index', $data);
    }

    public function slides()
    {
        $this->request->setGlobal('get', array_merge($_GET, ['tab' => 'hero_slides']));
        return $this->index();
    }

    public function features()
    {
        $this->request->setGlobal('get', array_merge($_GET, ['tab' => 'features']));
        return $this->index();
    }

    public function services()
    {
        $this->request->setGlobal('get', array_merge($_GET, ['tab' => 'services']));
        return $this->index();
    }

    public function testimonials()
    {
        $this->request->setGlobal('get', array_merge($_GET, ['tab' => 'testimonials']));
        return $this->index();
    }

    public function faqs()
    {
        $this->request->setGlobal('get', array_merge($_GET, ['tab' => 'faqs']));
        return $this->index();
    }

    public function footer()
    {
        $this->request->setGlobal('get', array_merge($_GET, ['tab' => 'footer']));
        return $this->index();
    }

    public function seo()
    {
        $this->request->setGlobal('get', array_merge($_GET, ['tab' => 'seo']));
        return $this->index();
    }
}
