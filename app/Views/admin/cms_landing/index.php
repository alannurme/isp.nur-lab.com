<?php
// admin/cms_landing/index.php
ob_start();
$project_root = defined('ROOTPATH') ? ROOTPATH : __DIR__ . '/../../../';
if (file_exists($project_root . 'backup/includes/session_config.php')) {
    require_once $project_root . 'backup/includes/session_config.php';
} elseif (file_exists(__DIR__ . '/../../../includes/session_config.php')) {
    require_once __DIR__ . '/../../../includes/session_config.php';
}

if (!isset($_SESSION['admin_logged_in'])) {
    if (function_exists('base_url')) {
        header("Location: " . base_url('login'));
    } else {
        header("Location: ../../index.php");
    }
    exit;
}

if (!class_exists('Database')) {
    $db_file = defined('ROOTPATH') ? ROOTPATH . 'includes/db.php' : __DIR__ . '/../../../includes/db.php';
    if (file_exists($db_file)) {
        require_once $db_file;
    }
}

if (!class_exists('CSRF')) {
    if (file_exists($project_root . 'includes/csrf.php')) {
        require_once $project_root . 'includes/csrf.php';
    } elseif (file_exists($project_root . 'backup/includes/csrf.php')) {
        require_once $project_root . 'backup/includes/csrf.php';
    } elseif (file_exists(__DIR__ . '/../../../includes/csrf.php')) {
        require_once __DIR__ . '/../../../includes/csrf.php';
    }
}

$db = Database::getInstance();

if (!function_exists('initializeSchema')) {
    if (file_exists($project_root . 'includes/schema.php')) {
        require_once $project_root . 'includes/schema.php';
    } elseif (file_exists($project_root . 'backup/includes/schema.php')) {
        require_once $project_root . 'backup/includes/schema.php';
    } elseif (file_exists(__DIR__ . '/../../../includes/schema.php')) {
        require_once __DIR__ . '/../../../includes/schema.php';
    }
}
if (function_exists('initializeSchema')) {
    initializeSchema();
}

$success = '';
$error = '';

// Export Features Action
if (isset($_GET['action']) && $_GET['action'] === 'export_features') {
    $feats = $db->fetchAll("SELECT icon, title, description, sort_order FROM landing_features ORDER BY sort_order ASC, id DESC");
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="landing_features_' . date('Ymd_His') . '.json"');
    echo json_encode($feats, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// Export Testimonials Action
if (isset($_GET['action']) && $_GET['action'] === 'export_testimonials') {
    $tests = $db->fetchAll("SELECT name, designation, quote, sort_order FROM landing_testimonials ORDER BY sort_order ASC, id DESC");
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="landing_testimonials_' . date('Ymd_His') . '.json"');
    echo json_encode($tests, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

$active_tab = $active_tab ?? ($_GET['tab'] ?? ($_POST['tab'] ?? 'landing'));

// Auto-create tables for slideshow, testimonials, and hero slides
try {
    $db->exec("CREATE TABLE IF NOT EXISTS landing_hero_slides (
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
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    // Add columns dynamically to existing table if they don't exist
    try { $db->exec("ALTER TABLE landing_hero_slides MODIFY COLUMN image_path VARCHAR(255) DEFAULT NULL;"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE landing_hero_slides ADD COLUMN seo_title VARCHAR(255) DEFAULT NULL;"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE landing_hero_slides ADD COLUMN seo_description TEXT DEFAULT NULL;"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE landing_hero_slides ADD COLUMN seo_keywords TEXT DEFAULT NULL;"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE landing_hero_slides ADD COLUMN img_pos_x INT DEFAULT 50;"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE landing_hero_slides ADD COLUMN img_pos_y INT DEFAULT 50;"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE landing_hero_slides ADD COLUMN img_scale INT DEFAULT 100;"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE landing_hero_slides ADD COLUMN content_pos_x INT DEFAULT 8;"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE landing_hero_slides ADD COLUMN content_pos_y INT DEFAULT 50;"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE landing_hero_slides ADD COLUMN layout_json TEXT DEFAULT NULL;"); } catch(Exception $e) {}
    try { $db->exec("ALTER TABLE landing_hero_slides ADD COLUMN badge_text VARCHAR(255) DEFAULT '🏆 Premium ISP Automation';"); } catch(Exception $e) {}



    $chk_seo_title = $db->fetchOne("SELECT id FROM settings WHERE setting_key = 'seo_home_title'");
    if (!$chk_seo_title) {
        $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('seo_home_title', ?)", ["Best ISP Software Bangladesh 2026 | MikroTik Billing & Management"]);
    }
    $chk_seo_desc = $db->fetchOne("SELECT id FROM settings WHERE setting_key = 'seo_home_description'");
    if (!$chk_seo_desc) {
        $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('seo_home_description', ?)", ["Bangladesh's #1 MikroTik billing and ISP management software. Automated PPPoE/Hotspot user management, bkash/Nagat payment gateway integration, real-time bandwidth monitoring & reseller billing."]);
    }
    $chk_seo_keys = $db->fetchOne("SELECT id FROM settings WHERE setting_key = 'seo_home_keywords'");
    if (!$chk_seo_keys) {
        $default_keys = "MikroTik configuration service, mikrotik router configuration bd, mikrotik pppoe server setup, mikrotik hotspot configuration, mikrotik dual wan load balancing, mikrotik bonding configuration, mikrotik firewall setup, mikrotik vlan configuration, mikrotik queue tree bandwidth management, mikrotik log server setup, mikrotik VPN server setup, mikrotik routeros v7 configuration, mikrotik FastTrack bypass setup, mikrotik failover configuration, NOC support service Bangladesh, NOC support, NOC support for ISP, network operation center support, BGP configuration mikrotik, OSPF routing configuration, ISP network troubleshooting, olt configuration service, cisco router NOC support, ISP network monitoring service, mikrotik bandwidth management setup, remote NOC support Bangladesh, isp network engineer service, free isp billing software, free mikrotik billing software, free isp management software, free pppoe billing software, free hotspot billing software, free mikrotik user manager alternative, free isp software bangladesh, free broadband billing software, free radius server billing, free isp CRM software, free isp billing script, free wifi billing software, free isp demo software, free trial isp billing software, ISP software Bangladesh, MikroTik billing software, PPPoE billing system, Hotspot billing software, ISP management software, MikroTik ISP software, isp billing software, internet service provider billing software, mikrotik software bangladesh, isp software price in bangladesh, best isp software bangladesh 2026, isp accounting software, reseller billing software, mikrotik bandwidth management, nur lab isp, isp customer portal, bkash auto payment isp, nagad auto payment isp, isp auto billing system, mikrotik hotspot voucher print, pppoe server billing software, broadband billing software bangladesh, isp CRM software, isp ERP software bangladesh, local isp management software, isp billing script, mikrotik radius server billing, isp management panel, cloud isp billing software, starlink isp billing software, starlink internet business software, starlink mikrotik billing, starlink hotspot billing software, starlink pppoe billing system, starlink satellite internet sharing software, starlink bandwidth management mikrotik, starlink wifi voucher system, starlink isp business in bangladesh, rural isp billing software starlink, wireless isp software, cable internet billing software, isp account management system, isp inventory management software, isp radius billing solution, isp fiber management software, isp network monitoring tool, isp daily collection app, isp mobile app for customer, isp billing app bangladesh, isp payment gateway integration, mikrotik auto disconnect script, mikrotik user expiry script, isp voucher print software, isp recharge card generator, isp monthly subscription software, মাইক্রোটিক কনফিগারেশন সার্ভিস, মাইক্রোটিক রাউটার সেটআপ, মাইক্রোটিক পিপিএইচপিই সার্ভার সেটআপ, মাইক্রোটিক হটস্পট সেটআপ, মাইক্রোটিক লোড ব্যালেন্সিং, মাইক্রোটিক ফায়ারওয়াল কনফিগারেশন, মাইক্রোটিক ভিল্যান কনফিগারেশন, মাইক্রোটিক এনওসি সাপোর্ট, আইএসপি নেটওয়ার্ক সাপোর্ট, ২৪/৭ এনওসি সাপোর্ট, ওএলটি কনফিগারেশন, বিজিপি কনফিগারেশন বাংলাদেশ, ফ্রী আইএসপি সফটওয়্যার, ফ্রি মাইক্রোটিক বিলিং সফটওয়্যার, ফ্রি ইন্টারনেট বিলিং সফটওয়্যার, ফ্রি আইএসপি ম্যানেজমেন্ট সিস্টেম, ফ্রী হটস্পট ভাউচার সফটওয়্যার, ফ্রী পিপিপিওই বিলিং, ফ্রি ওয়াইফাই বিলিং সফটওয়্যার, ফ্রি আইএসপি সফটওয়্যার ট্রায়াল, আইএসপি সফটওয়্যার, মাইক্রোটিক বিলিং সফটওয়্যার, আইএসপি বিলিং সিস্টেম বাংলাদেশ, পিপিপিওই বিলিং, হটস্পট ভাউচার সফটওয়্যার, স্টা লিংক বিলিং সফটওয়্যার, স্টারলিংক ব্রডব্যান্ড বিলিং, স্টারলিংক ইন্টারনেট ব্যবসায় সফটওয়্যার, স্টারলিংক মাইক্রোটিক ভাউচার, মাইক্রোটিক রাউটার বিলিং সফটওয়্যার, internet billing software, auto bkash billing isp, customer billing software bangladesh, isp software price, best isp software bangladesh, online internet billing, broadband billing software, isp management system, mikrotik bandwidth management, dish and internet billing software, wifi billing software, voucher print software, মাইক্রোটিক রাউটার বিলিং সফটওয়্যার, ইন্টারনেট বিলিং সফটওয়্যার, অটো বিকাশ বিলিং আইএসপি, কাস্টমার বিলিং সফটওয়্যার বাংলাদেশ, আইএসপি সফটওয়্যার দাম, বাংলাদেশের সেরা আইএসপি সফটওয়্যার, অনলাইন internet billing, broadband billing software, isp management system, mikrotik bandwidth management, dish and internet billing software, wifi billing software, voucher print software, মাইক্রোটিক রাউটার বিলিং সফটওয়্যার, ইন্টারনেট বিলিং সফটওয়্যার, অটো বিকাশ বিলিং আইএসপি, কাস্টমার বিলিং সফটওয়্যার বাংলাদেশ, আইএসপি সফটওয়্যার দাম, বাংলাদেশের সেরা আইএসপি সফটওয়্যার, অনলাইন ইন্টারনেট বিলিং, ব্রডব্যান্ড বিলিং সফটওয়্যার, আইএসপি ম্যানেজমেন্ট সিস্টেম, মাইক্রোটিক ব্যান্ডউইথ ম্যানেজমেন্ট, ডিশ ও ইন্টারনেট বিলিং সফটওয়্যার, ওয়াইফাই বিলিং সফটওয়্যার, ভাউচার তৈরি সফটওয়্যার";
        $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES ('seo_home_keywords', ?)", [$default_keys]);
    }

    $db->exec("CREATE TABLE IF NOT EXISTS landing_demo_slides (
        id INT AUTO_INCREMENT PRIMARY KEY,
        image_path VARCHAR(255) NOT NULL,
        title VARCHAR(255) DEFAULT NULL,
        sort_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    
    $db->exec("CREATE TABLE IF NOT EXISTS landing_testimonials (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        designation VARCHAR(255) NOT NULL,
        quote TEXT NOT NULL,
        sort_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
} catch (Exception $e) {}

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::verifyPost();
    $active_tab = $_POST['tab'] ?? 'landing';

    if ($active_tab === 'testimonials') {
        if (isset($_POST['add_testimonial'])) {
            $db->exec("INSERT INTO landing_testimonials (name, designation, quote, sort_order) VALUES (?, ?, ?, ?)", [
                $_POST['name'],
                $_POST['designation'],
                $_POST['quote'],
                (int)($_POST['sort_order'] ?? 0)
            ]);
            $success = "Testimonial added successfully!";
        } elseif (isset($_POST['edit_testimonial'])) {
            $db->exec("UPDATE landing_testimonials SET name = ?, designation = ?, quote = ?, sort_order = ? WHERE id = ?", [
                $_POST['name'],
                $_POST['designation'],
                $_POST['quote'],
                (int)($_POST['sort_order'] ?? 0),
                (int)$_POST['testimonial_id']
            ]);
            $success = "Testimonial updated successfully!";
        } elseif (isset($_POST['delete_testimonial'])) {
            $db->exec("DELETE FROM landing_testimonials WHERE id = ?", [$_POST['testimonial_id']]);
            $success = "Testimonial deleted!";
        } elseif (isset($_POST['import_testimonials'])) {
            if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] === UPLOAD_ERR_OK) {
                $content = file_get_contents($_FILES['import_file']['tmp_name']);
                $data = json_decode($content, true);
                if (is_array($data)) {
                    $clear = isset($_POST['clear_existing']) && $_POST['clear_existing'] == '1';
                    if ($clear) {
                        $db->exec("DELETE FROM landing_testimonials");
                    }
                    $count = 0;
                    foreach ($data as $test) {
                        if (isset($test['name'], $test['designation'], $test['quote'])) {
                            $db->exec("INSERT INTO landing_testimonials (name, designation, quote, sort_order) VALUES (?, ?, ?, ?)", [
                                $test['name'],
                                $test['designation'],
                                $test['quote'],
                                (int)($test['sort_order'] ?? 0)
                            ]);
                            $count++;
                        }
                    }
                    $success = "Successfully imported $count testimonials!";
                } else {
                    $error = "Invalid JSON file format.";
                }
            } else {
                $error = "Please upload a valid JSON file.";
            }
        }
    } elseif ($active_tab === 'hero_slides') {
        if (isset($_POST['add_hero_slide']) || isset($_POST['edit_hero_slide'])) {
            $cta_text = !empty($_POST['cta_text']) ? $_POST['cta_text'] : 'View Pricing & Plans';
            $cta_url  = !empty($_POST['cta_url']) ? $_POST['cta_url'] : '#pricing';
            $video_url = !empty($_POST['video_url']) ? $_POST['video_url'] : null;
            $seo_title = !empty($_POST['seo_title']) ? $_POST['seo_title'] : null;
            $seo_description = !empty($_POST['seo_description']) ? $_POST['seo_description'] : null;
            $seo_keywords = !empty($_POST['seo_keywords']) ? $_POST['seo_keywords'] : null;
            $badge_text = !empty($_POST['badge_text']) ? $_POST['badge_text'] : '🏆 Premium ISP Automation';
            $layout_json = !empty($_POST['layout_json']) ? $_POST['layout_json'] : null;
            $slide_title = $_POST['title'] ?? 'Best MikroTik Billing & ISP Management Software';
            $slide_subtitle = $_POST['subtitle'] ?? '';
            $sort_order = (int)($_POST['sort_order'] ?? 0);
            $img_pos_x = (int)($_POST['img_pos_x'] ?? 50);
            $img_pos_y = (int)($_POST['img_pos_y'] ?? 50);
            $img_scale = (int)($_POST['img_scale'] ?? 100);
        }

        if (isset($_POST['add_hero_slide'])) {
            $image_path = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
                if (in_array(strtolower($ext), $allowed)) {
                    $filename = 'hero_' . time() . '_' . uniqid() . '.' . $ext;
                    $target1 = FCPATH . 'uploads/' . $filename;
                    $target2 = ROOTPATH . 'uploads/' . $filename;
                    if (!is_dir(FCPATH . 'uploads')) @mkdir(FCPATH . 'uploads', 0755, true);
                    if (!is_dir(ROOTPATH . 'uploads')) @mkdir(ROOTPATH . 'uploads', 0755, true);
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $target1)) {
                        @copy($target1, $target2);
                        $image_path = 'uploads/' . $filename;
                    } elseif (move_uploaded_file($_FILES['image']['tmp_name'], $target2)) {
                        @copy($target2, $target1);
                        $image_path = 'uploads/' . $filename;
                    }
                }
            }
            $db->exec("INSERT INTO landing_hero_slides (title, subtitle, image_path, cta_text, cta_url, video_url, sort_order, seo_title, seo_description, seo_keywords, img_pos_x, img_pos_y, img_scale, layout_json, badge_text) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)", [
                $slide_title,
                $slide_subtitle,
                $image_path,
                $cta_text,
                $cta_url,
                $video_url,
                $sort_order,
                $seo_title,
                $seo_description,
                $seo_keywords,
                $img_pos_x,
                $img_pos_y,
                $img_scale,
                $layout_json,
                $badge_text
            ]);
            $success = "Hero slide added successfully!";
        } elseif (isset($_POST['edit_hero_slide'])) {
            $image_path = '';
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg'];
                if (in_array(strtolower($ext), $allowed)) {
                    $filename = 'hero_' . time() . '_' . uniqid() . '.' . $ext;
                    $target1 = FCPATH . 'uploads/' . $filename;
                    $target2 = ROOTPATH . 'uploads/' . $filename;
                    if (!is_dir(FCPATH . 'uploads')) @mkdir(FCPATH . 'uploads', 0755, true);
                    if (!is_dir(ROOTPATH . 'uploads')) @mkdir(ROOTPATH . 'uploads', 0755, true);
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $target1)) {
                        @copy($target1, $target2);
                        $image_path = 'uploads/' . $filename;
                    } elseif (move_uploaded_file($_FILES['image']['tmp_name'], $target2)) {
                        @copy($target2, $target1);
                        $image_path = 'uploads/' . $filename;
                    }
                }
            }
            
            $remove_image = isset($_POST['remove_image']) && $_POST['remove_image'] == '1';
            $slide_id = (int)($_POST['slide_id'] ?? 0);
            
            if ($remove_image) {
                $db->exec("UPDATE landing_hero_slides SET title = ?, subtitle = ?, image_path = NULL, cta_text = ?, cta_url = ?, video_url = ?, sort_order = ?, seo_title = ?, seo_description = ?, seo_keywords = ?, img_pos_x = ?, img_pos_y = ?, img_scale = ?, layout_json = ?, badge_text = ? WHERE id = ?", [
                    $slide_title, $slide_subtitle,
                    $cta_text,
                    $cta_url,
                    $video_url,
                    $sort_order,
                    $seo_title, $seo_description, $seo_keywords,
                    $img_pos_x, $img_pos_y, $img_scale,
                    $layout_json,
                    $badge_text,
                    $slide_id
                ]);
            } elseif ($image_path !== '') {
                $db->exec("UPDATE landing_hero_slides SET title = ?, subtitle = ?, image_path = ?, cta_text = ?, cta_url = ?, video_url = ?, sort_order = ?, seo_title = ?, seo_description = ?, seo_keywords = ?, img_pos_x = ?, img_pos_y = ?, img_scale = ?, layout_json = ?, badge_text = ? WHERE id = ?", [
                    $slide_title, $slide_subtitle, $image_path,
                    $cta_text,
                    $cta_url,
                    $video_url,
                    $sort_order,
                    $seo_title, $seo_description, $seo_keywords,
                    $img_pos_x, $img_pos_y, $img_scale,
                    $layout_json,
                    $badge_text,
                    $slide_id
                ]);
            } else {
                $db->exec("UPDATE landing_hero_slides SET title = ?, subtitle = ?, cta_text = ?, cta_url = ?, video_url = ?, sort_order = ?, seo_title = ?, seo_description = ?, seo_keywords = ?, img_pos_x = ?, img_pos_y = ?, img_scale = ?, layout_json = ?, badge_text = ? WHERE id = ?", [
                    $slide_title, $slide_subtitle,
                    $cta_text,
                    $cta_url,
                    $video_url,
                    $sort_order,
                    $seo_title, $seo_description, $seo_keywords,
                    $img_pos_x, $img_pos_y, $img_scale,
                    $layout_json,
                    $badge_text,
                    $slide_id
                ]);
            }
            $success = "Hero slide updated successfully!";
        } elseif (isset($_POST['delete_hero_slide'])) {
            $db->exec("DELETE FROM landing_hero_slides WHERE id = ?", [(int)$_POST['slide_id']]);
            $success = "Hero slide deleted!";
        }
    } elseif ($active_tab === 'landing') {
        if (isset($_POST['save_landing'])) {
            $landing_keys = ['hero_title', 'hero_subtitle', 'hero_cta_text', 'landing_primary_color', 'landing_logo_url'];
            foreach ($landing_keys as $key) {
                if (isset($_POST[$key])) {
                    $chk = $db->fetchOne("SELECT id FROM settings WHERE setting_key = ?", [$key]);
                    if ($chk) {
                        $db->exec("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$_POST[$key], $key]);
                    } else {
                        $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)", [$key, $_POST[$key]]);
                    }
                }
            }
        }
    } elseif ($active_tab === 'seo') {
        if (isset($_POST['save_seo'])) {
            $seo_keys = ['seo_home_title', 'seo_home_description', 'seo_home_keywords'];
            foreach ($seo_keys as $key) {
                if (isset($_POST[$key])) {
                    $chk = $db->fetchOne("SELECT id FROM settings WHERE setting_key = ?", [$key]);
                    if ($chk) {
                        $db->exec("UPDATE settings SET setting_value = ? WHERE setting_key = ?", [$_POST[$key], $key]);
                    } else {
                        $db->exec("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)", [$key, $_POST[$key]]);
                    }
                }
            }
            $success = "Homepage SEO Settings updated successfully!";
        }
    } elseif ($active_tab === 'footer') {
        if (isset($_POST['save_footer'])) {
            $footer_keys = ['site_name', 'about_content', 'contact_phone', 'contact_email', 'contact_address', 'office_hours', 'social_facebook', 'social_twitter', 'social_instagram'];
            foreach ($footer_keys as $key) {
                if (isset($_POST[$key])) {
                    $db->exec("REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)", [$key, $_POST[$key]]);
                }
            }
            $success = "Footer settings updated!";
        }
    } elseif ($active_tab === 'faqs') {
        if (isset($_POST['add_faq'])) {
            $db->exec("INSERT INTO landing_faqs (question, answer, sort_order) VALUES (?, ?, ?)", [
                $_POST['question'],
                $_POST['answer'],
                (int) ($_POST['sort_order'] ?? 0)
            ]);
            $success = "FAQ added successfully!";
        } elseif (isset($_POST['delete_faq'])) {
            $db->exec("DELETE FROM landing_faqs WHERE id = ?", [$_POST['faq_id']]);
            $success = "FAQ deleted!";
        }
    } elseif ($active_tab === 'features') {
        if (isset($_POST['add_feature'])) {
            $db->exec("INSERT INTO landing_features (icon, title, description, sort_order) VALUES (?, ?, ?, ?)", [
                $_POST['icon'],
                $_POST['title'],
                $_POST['description'],
                (int)($_POST['sort_order'] ?? 0)
            ]);
            $success = "Feature added successfully!";
        } elseif (isset($_POST['import_features'])) {
            if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] === UPLOAD_ERR_OK) {
                $content = file_get_contents($_FILES['import_file']['tmp_name']);
                $data = json_decode($content, true);
                if (is_array($data)) {
                    $clear = isset($_POST['clear_existing']) && $_POST['clear_existing'] == '1';
                    if ($clear) {
                        $db->exec("DELETE FROM landing_features");
                    }
                    $count = 0;
                    foreach ($data as $feat) {
                        if (isset($feat['icon'], $feat['title'], $feat['description'])) {
                            $db->exec("INSERT INTO landing_features (icon, title, description, sort_order) VALUES (?, ?, ?, ?)", [
                                $feat['icon'],
                                $feat['title'],
                                $feat['description'],
                                (int)($feat['sort_order'] ?? 0)
                            ]);
                            $count++;
                        }
                    }
                    $success = "Successfully imported $count features!";
                } else {
                    $error = "Invalid JSON file format.";
                }
            } else {
                $error = "Please upload a valid JSON file.";
            }
        } elseif (isset($_POST['delete_feature'])) {
            $db->exec("DELETE FROM landing_features WHERE id = ?", [$_POST['feature_id']]);
            $success = "Feature deleted!";
        }
    } elseif ($active_tab === 'services') {
        if (isset($_POST['add_service'])) {
            $db->exec("INSERT INTO landing_services (title, price, period, tagline, icon, features, sort_order, button_color) VALUES (?, ?, ?, ?, ?, ?, ?, ?)", [
                $_POST['title'],
                $_POST['price'],
                $_POST['period'],
                $_POST['tagline'],
                $_POST['icon'],
                $_POST['features'],
                (int)($_POST['sort_order'] ?? 0),
                $_POST['button_color']
            ]);
            $success = "Service package added!";
        } elseif (isset($_POST['edit_service'])) {
            $db->exec("UPDATE landing_services SET title=?, price=?, period=?, tagline=?, icon=?, features=?, sort_order=?, button_color=? WHERE id=?", [
                $_POST['title'],
                $_POST['price'],
                $_POST['period'],
                $_POST['tagline'],
                $_POST['icon'],
                $_POST['features'],
                (int)($_POST['sort_order'] ?? 0),
                $_POST['button_color'],
                $_POST['service_id']
            ]);
            $success = "Service package updated!";
        } elseif (isset($_POST['delete_service'])) {
            $db->exec("DELETE FROM landing_services WHERE id = ?", [$_POST['service_id']]);
            $success = "Service package removed!";
        }
    }
}

// Fetch Data
$settings_rows = $db->fetchAll("SELECT * FROM settings");
$settings = [];
foreach ($settings_rows as $row) {
    if (isset($row['setting_key'])) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}
$faqs = $db->fetchAll("SELECT * FROM landing_faqs ORDER BY sort_order ASC, id DESC");
$features = $db->fetchAll("SELECT * FROM landing_features ORDER BY sort_order ASC, id DESC");
$services = $db->fetchAll("SELECT * FROM landing_services ORDER BY sort_order ASC, id DESC");
$demo_slides = $db->fetchAll("SELECT * FROM landing_demo_slides ORDER BY sort_order ASC, id DESC");
$testimonials = $db->fetchAll("SELECT * FROM landing_testimonials ORDER BY sort_order ASC, id DESC");
$hero_slides = $db->fetchAll("SELECT * FROM landing_hero_slides ORDER BY sort_order ASC, id DESC");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Frontend CMS | Admin</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/style.css') : '../../assets/css/style.css' ?>">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700;800&family=Mina:wght@400;700&family=Montserrat:wght@300;400;500;600;700;800&family=Noto+Sans+Bangla:wght@300;400;500;600;700&family=Noto+Serif+Bangla:wght@300;400;500;600;700&family=Outfit:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Poppins:wght@300;400;500;600;700;800&family=Galada&display=swap" rel="stylesheet">
    <?php
    if (file_exists($project_root . 'includes/favicon.php')) {
        include $project_root . 'includes/favicon.php';
    } elseif (file_exists($project_root . 'backup/includes/favicon.php')) {
        include $project_root . 'backup/includes/favicon.php';
    } elseif (file_exists(__DIR__ . '/../../../includes/favicon.php')) {
        include __DIR__ . '/../../../includes/favicon.php';
    }
    ?>    <style>
        .tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #334155;
        }

        .tab {
            padding: 10px 20px;
            cursor: pointer;
            color: #94a3b8;
            font-weight: 500;
            text-decoration: none;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            transition: 0.3s;
        }

        .tab.active {
            color: #3b82f6;
            border-bottom-color: #3b82f6;
        }

        .cms-card {
            background: rgba(30, 41, 59, 0.5);
            padding: 25px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .input-group {
            margin-bottom: 20px;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            font-size: 14px;
            color: #cbd5e1;
        }

        .input-field {
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            background: #0f172a;
            border: 1px solid #334155;
            color: white;
            box-sizing: border-box;
        }

        @media (max-width: 1024px) {
            .main-content {
                padding: 80px 15px 15px !important;
            }
            .sidebar {
                left: -260px !important;
            }
            .sidebar.active {
                left: 0 !important;
            }
        }

        @media (max-width: 768px) {
            .tabs {
                overflow-x: auto;
                white-space: nowrap;
                padding-bottom: 5px;
            }
            .tab {
                padding: 10px 15px;
                font-size: 14px;
            }
            .cms-card {
                padding: 15px;
            }
            .admin-grid {
                grid-template-columns: 1fr !important;
                gap: 15px !important;
            }
            header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
                margin-bottom: 20px;
            }
        }
    </style>
</head>

<body>
    <?php
    $admin_sidebar_file = APPPATH . 'Views/admin/includes/sidebar.php';
    if (!file_exists($admin_sidebar_file)) {
        $admin_sidebar_file = $project_root . 'backup/admin/includes/sidebar.php';
    }
    if (!file_exists($admin_sidebar_file)) {
        $admin_sidebar_file = __DIR__ . '/../includes/sidebar.php';
    }
    if (file_exists($admin_sidebar_file)) {
        include $admin_sidebar_file;
    }
    ?>
    <main class="main-content">
        <header>
            <h2 style="font-size: 24px; font-weight: 700;">Frontend CMS</h2>
            <p style="color: var(--text-muted);">Configure your premium landing page content.</p>
        </header>

        <?php if ($success): ?>
            <div
                style="padding: 12px; background: rgba(16, 185, 129, 0.1); color: #34d399; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(16, 185, 129, 0.2);">
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div
                style="padding: 12px; background: rgba(239, 68, 68, 0.1); color: #f87171; border-radius: 8px; margin-bottom: 20px; border: 1px solid rgba(239, 68, 68, 0.2);">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        

        <div class="cms-card">
            <?php if ($active_tab === 'landing'): ?>
                <h3>Landing Page Hero & Branding</h3>
                <p style="color: var(--text-muted); margin-bottom: 25px;">Update high-level content and design tokens.</p>

                <form action="" method="POST">
                    <input type="hidden" name="tab" value="landing">
                    <?= csrf_field() ?>

                    <div class="cms-card"
                        style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); margin-bottom: 20px;">
                        <h4 style="margin-bottom: 20px; color: var(--primary);">Hero Section</h4>
                        <div class="input-group">
                            <label>Hero Title</label>
                            <input type="text" name="hero_title" class="input-field"
                                value="<?= htmlspecialchars($settings['hero_title'] ?? 'Enterprise Grade ISP Management.') ?>">
                        </div>
                        <div class="input-group">
                            <label>Hero Subtitle</label>
                            <textarea name="hero_subtitle" class="input-field"
                                rows="3"><?= htmlspecialchars($settings['hero_subtitle'] ?? 'Streamline your network operations, automate billing, and manage customers with our all-in-one SaaS solution.') ?></textarea>
                        </div>
                        <div class="input-group">
                            <label>CTA Button Text</label>
                            <input type="text" name="hero_cta_text" class="input-field"
                                value="<?= htmlspecialchars($settings['hero_cta_text'] ?? 'See Pricing') ?>">
                        </div>
                    </div>

                    <div class="cms-card"
                        style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05);">
                        <h4 style="margin-bottom: 20px; color: var(--primary);">Branding & Colors</h4>
                        <div class="admin-grid">
                            <div class="input-group">
                                <label>Primary Theme Color</label>
                                <div style="display: flex; gap: 10px;">
                                    <input type="color" name="landing_primary_color" class="input-field"
                                        style="width: 60px; padding: 5px; height: 45px;"
                                        value="<?= htmlspecialchars($settings['landing_primary_color'] ?? '#3b82f6') ?>">
                                    <input type="text" class="input-field"
                                        value="<?= htmlspecialchars($settings['landing_primary_color'] ?? '#3b82f6') ?>"
                                        readonly>
                                </div>
                            </div>
                            <div class="input-group">
                                <label>Landing Logo URL</label>
                                <input type="text" name="landing_logo_url" class="input-field"
                                    value="<?= htmlspecialchars($settings['landing_logo_url'] ?? 'assets/img/logo.png') ?>">
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="save_landing" class="login-btn" style="margin-top: 25px;">Save Landing
                        Settings</button>
                </form>

            <?php elseif ($active_tab === 'features'): ?>
                    <h3>Manage Features</h3>
                    <p style="color: var(--text-muted); margin-bottom: 25px;">Add or remove features highlighted on your landing page.</p>

                    <!-- Export & Import Features Panel -->
                    <div style="display: flex; gap: 15px; margin-bottom: 30px; flex-wrap: wrap;">
                        <div class="cms-card" style="flex: 1; min-width: 250px; background: rgba(255,255,255,0.02); display: flex; align-items: center; justify-content: space-between; padding: 20px; border: 1px solid rgba(255,255,255,0.05);">
                            <div>
                                <h4 style="margin-bottom: 5px;">Export Features</h4>
                                <p style="color: var(--text-muted); font-size: 12px; line-height: 1.4;">Save current feature list to a JSON file.</p>
                            </div>
                            <a href="?action=export_features" class="login-btn" style="text-decoration: none; text-align: center; font-size: 13px; padding: 10px 20px; width: auto;"><i class="fas fa-download" style="margin-right: 6px;"></i> Export</a>
                        </div>

                        <div class="cms-card" style="flex: 1.5; min-width: 320px; background: rgba(255,255,255,0.02); padding: 20px; border: 1px solid rgba(255,255,255,0.05);">
                            <h4 style="margin-bottom: 5px;">Import Features</h4>
                            <p style="color: var(--text-muted); font-size: 12px; margin-bottom: 12px; line-height: 1.4;">Upload a previously exported features JSON file.</p>
                            <form action="" method="POST" enctype="multipart/form-data" style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap; margin: 0;">
                                <input type="hidden" name="tab" value="features">
                                <?= CSRF::tokenField() ?>
                                <input type="file" name="import_file" required accept=".json" class="input-field" style="padding: 6px; font-size: 12px; flex: 1; min-width: 150px;">
                                <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; color: #cbd5e1; cursor: pointer; user-select: none;">
                                    <input type="checkbox" name="clear_existing" value="1" checked style="width: auto;"> Clear list
                                </label>
                                <button type="submit" name="import_features" class="login-btn" style="font-size: 13px; padding: 10px 20px; width: auto;"><i class="fas fa-upload" style="margin-right: 6px;"></i> Import</button>
                            </form>
                        </div>
                    </div>

                    <div class="cms-card" style="margin-bottom: 30px; background: rgba(255,255,255,0.02);">
                        <h4 style="margin-bottom: 20px;">Add New Feature</h4>
                        <form action="" method="POST">
                            <input type="hidden" name="tab" value="features">
                            <?= CSRF::tokenField() ?>
                            <div class="admin-grid">
                                <div class="input-group">
                                    <label>Icon (FontAwesome Class)</label>
                                    <input type="text" name="icon" class="input-field" required placeholder="e.g. fa-network-wired">
                                    <small style="color: #64748b;">Find icons at <a href="https://fontawesome.com/icons" target="_blank" style="color: var(--primary);">fontawesome.com</a></small>
                                </div>
                                <div class="input-group">
                                    <label>Title</label>
                                    <input type="text" name="title" class="input-field" required placeholder="e.g. High Speed Fiber">
                                </div>
                            </div>
                            <div class="input-group">
                                <label>Description</label>
                                <textarea name="description" class="input-field" rows="3" required placeholder="Briefly describe the feature..."></textarea>
                            </div>
                            <div class="input-group">
                                <label>Sort Order</label>
                                <input type="number" name="sort_order" class="input-field" value="0">
                            </div>
                            <button type="submit" name="add_feature" class="login-btn">Add Feature</button>
                        </form>
                    </div>

                    <h4 style="margin-bottom: 15px;">Existing Features</h4>
                    <?php if (empty($features)): ?>
                        <p style="color: var(--text-muted);">No features added yet.</p>
                    <?php else: ?>
                        <div class="admin-grid">
                            <?php foreach ($features as $feat): ?>
                                <div class="cms-card" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); position: relative;">
                                    <form action="" method="POST" onsubmit="return confirm('Delete this feature?');" style="position: absolute; top: 15px; right: 15px;">
                                        <input type="hidden" name="tab" value="features">
                                        <input type="hidden" name="feature_id" value="<?= $feat['id'] ?>">
                                        <?= CSRF::tokenField() ?>
                                        <button type="submit" name="delete_feature" style="background: none; border: none; color: #ef4444; cursor: pointer;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    <div style="font-size: 24px; color: var(--primary); margin-bottom: 15px;">
                                        <i class="fas <?= htmlspecialchars($feat['icon']) ?>"></i>
                                    </div>
                                    <h4 style="margin-bottom: 10px;"><?= htmlspecialchars($feat['title']) ?></h4>
                                    <p style="font-size: 14px; color: #94a3b8; margin-bottom: 10px;"><?= htmlspecialchars($feat['description']) ?></p>
                                    <small style="color: #64748b;">Order: <?= $feat['sort_order'] ?></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

            <?php elseif ($active_tab === 'faqs'): ?>
                <h3>Manage FAQs</h3>
                <p style="color: var(--text-muted); margin-bottom: 25px;">Add or remove frequently asked questions for your
                    landing page.</p>

                <div class="cms-card" style="margin-bottom: 30px; background: rgba(255,255,255,0.02);">
                    <h4 style="margin-bottom: 20px;">Add New FAQ</h4>
                    <form action="" method="POST">
                        <input type="hidden" name="tab" value="faqs">
                        <?= CSRF::tokenField() ?>
                        <div class="input-group">
                            <label>Question</label>
                            <input type="text" name="question" class="input-field" required
                                placeholder="e.g. Is this software free?">
                        </div>
                        <div class="input-group">
                            <label>Answer</label>
                            <textarea name="answer" class="input-field" rows="3" required
                                placeholder="Provide a detailed answer..."></textarea>
                        </div>
                        <div class="input-group">
                            <label>Sort Order</label>
                            <input type="number" name="sort_order" class="input-field" value="0">
                        </div>
                        <button type="submit" name="add_faq" class="login-btn">Add FAQ</button>
                    </form>
                </div>

                <h4 style="margin-bottom: 15px;">Existing FAQs</h4>
                <?php if (empty($faqs)): ?>
                    <p style="color: var(--text-muted);">No FAQs added yet.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <?php foreach ($faqs as $f): ?>
                            <div class="cms-card"
                                style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: start;">
                                <div style="flex: 1;">
                                    <strong style="color: var(--primary); display: block; margin-bottom: 5px;">Q:
                                        <?= htmlspecialchars($f['question']) ?></strong>
                                    <p style="font-size: 14px; color: #94a3b8;">A: <?= htmlspecialchars($f['answer']) ?></p>
                                    <small style="color: #64748b;">Order: <?= $f['sort_order'] ?></small>
                                </div>
                                <form action="" method="POST" onsubmit="return confirm('Delete this FAQ?');">
                                    <input type="hidden" name="tab" value="faqs">
                                    <input type="hidden" name="faq_id" value="<?= $f['id'] ?>">
                                    <?= CSRF::tokenField() ?>
                                    <button type="submit" name="delete_faq" class="btn-delete"
                                        style="background: none; border: none; color: #ef4444; cursor: pointer;">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            <?php elseif ($active_tab === 'seo'): ?>
                <h3>Homepage SEO Settings</h3>
                <p style="color: var(--text-muted); margin-bottom: 25px;">View and edit meta keywords, titles, and descriptions for search engine optimization.</p>

                <form action="" method="POST" style="margin-bottom: 40px;">
                    <input type="hidden" name="tab" value="seo">
                    <?= CSRF::tokenField() ?>

                    <div class="cms-card" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05); margin-bottom: 20px;">
                        <h4 style="margin-bottom: 20px; color: var(--primary);">General Homepage SEO</h4>
                        
                        <div class="input-group">
                            <label>SEO Meta Title (Homepage)</label>
                            <input type="text" name="seo_home_title" class="input-field" value="<?= htmlspecialchars($settings['seo_home_title'] ?? '') ?>" placeholder="e.g. Best ISP Software & Billing System in Bangladesh">
                        </div>

                        <div class="input-group">
                            <label>SEO Meta Description</label>
                            <textarea name="seo_home_description" class="input-field" rows="3" placeholder="e.g. Complete automation software for Mikrotik billing and client management."><?= htmlspecialchars($settings['seo_home_description'] ?? '') ?></textarea>
                        </div>

                        <div class="input-group">
                            <label>SEO Meta Keywords (comma separated)</label>
                            <input type="text" name="seo_home_keywords" class="input-field" value="<?= htmlspecialchars($settings['seo_home_keywords'] ?? '') ?>" placeholder="e.g. isp software, mikrotik billing, dhaka isp billing">
                        </div>

                        <button type="submit" name="save_seo" class="login-btn">Save Homepage SEO</button>
                    </div>
                </form>

                <h4 style="margin-bottom: 15px; color: white;">Slider-specific SEO Keywords</h4>
                <p style="color: var(--text-muted); margin-bottom: 20px; font-size: 14px;">Each slide can define its own unique SEO keywords. Go to the "Hero Slideshow" tab to add or edit slide-specific SEO data.</p>
                
                <div class="admin-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 45px;">
                    <?php foreach ($hero_slides as $slide): ?>
                        <div class="cms-card" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); display: flex; flex-direction: column; justify-content: space-between;">
                            <div>
                                <h4 style="margin-bottom: 10px; color: white;"><?= htmlspecialchars($slide['title']) ?></h4>
                                <div style="font-size: 13px; color: #94a3b8; line-height: 1.6; margin-bottom: 15px;">
                                    <div style="margin-bottom: 5px;"><strong>SEO Title:</strong> <?= htmlspecialchars($slide['seo_title'] ?: 'Not set') ?></div>
                                    <div style="margin-bottom: 5px;"><strong>Description:</strong> <?= htmlspecialchars($slide['seo_description'] ?: 'Not set') ?></div>
                                    <div><strong>Keywords:</strong> <?= htmlspecialchars($slide['seo_keywords'] ?: 'Not set') ?></div>
                                </div>
                            </div>
                            <a href="?tab=hero_slides&edit_slide=<?= $slide['id'] ?>" class="login-btn" style="display: inline-block; padding: 8px 15px; font-size: 13px; text-decoration: none; text-align: center; width: auto; align-self: flex-start; margin-top: auto;">Edit SEO / Slide Details</a>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php elseif ($active_tab === 'footer'): ?>
                <h3>Footer & Company Info</h3>
                <p style="color: var(--text-muted); margin-bottom: 25px;">Manage contact details and social media links appearing in the footer.</p>

                <form action="" method="POST">
                    <input type="hidden" name="tab" value="footer">
                    <?= CSRF::tokenField() ?>
                    <div class="input-group"><label>Site Display Name</label><input type="text" name="site_name"
                            class="input-field" value="<?= htmlspecialchars($settings['site_name'] ?? '') ?>"></div>
                    <div class="input-group"><label>About Us Short Description</label><textarea name="about_content"
                            class="input-field"
                            rows="3"><?= htmlspecialchars($settings['about_content'] ?? '') ?></textarea></div>

                    <div class="admin-grid">
                        <div class="input-group"><label>Contact Phone</label><input type="text" name="contact_phone"
                                class="input-field" value="<?= htmlspecialchars($settings['contact_phone'] ?? '') ?>"></div>
                        <div class="input-group"><label>Contact Email</label><input type="email" name="contact_email"
                                class="input-field" value="<?= htmlspecialchars($settings['contact_email'] ?? '') ?>"></div>
                    </div>

                    <div class="input-group"><label>Office Address</label><input type="text" name="contact_address"
                            class="input-field" value="<?= htmlspecialchars($settings['contact_address'] ?? '') ?>"></div>

                    <h4 style="margin: 20px 0; color: var(--primary);">Social Media Links</h4>
                    <div class="admin-grid">
                        <div class="input-group"><label><i class="fab fa-facebook"></i> Facebook URL</label><input
                                type="text" name="social_facebook" class="input-field"
                                value="<?= htmlspecialchars($settings['social_facebook'] ?? '') ?>"></div>
                        <div class="input-group"><label><i class="fab fa-twitter"></i> Twitter URL</label><input type="text"
                                name="social_twitter" class="input-field"
                                value="<?= htmlspecialchars($settings['social_twitter'] ?? '') ?>"></div>
                    </div>

                    <button type="submit" name="save_footer" class="login-btn">Save Footer Info</button>
                </form>

            <?php elseif ($active_tab === 'hero_slides'): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                    <div>
                        <h3 style="font-size: 22px; font-weight: 700; color: #fff; margin-bottom: 5px;">Hero Slider Images</h3>
                        <p style="color: var(--text-muted); font-size: 14px; margin: 0;">Upload and manage slider images for your homepage hero slider.</p>
                    </div>
                </div>

                <?php 
                    $edit_slide = null;
                    if (isset($_GET['edit_slide'])) {
                        $edit_slide = $db->fetchOne("SELECT * FROM landing_hero_slides WHERE id = ?", [$_GET['edit_slide']]);
                    }
                ?>

                <!-- Ultra-Simple Slide Upload Form -->
                <div class="cms-card" style="margin-bottom: 35px; background: rgba(30, 41, 59, 0.4); border: 1px solid rgba(255, 255, 255, 0.08); padding: 25px; border-radius: 16px;">
                    <h4 style="margin-bottom: 20px; color: #fff; font-size: 17px; font-weight: 700;">
                        <i class="fas <?= $edit_slide ? 'fa-edit' : 'fa-cloud-upload-alt' ?>" style="color: var(--primary); margin-right: 8px;"></i>
                        <?= $edit_slide ? 'Edit Slider Image' : 'Upload New Slider Image' ?>
                    </h4>

                    <form action="" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="tab" value="hero_slides">
                        <input type="hidden" name="title" value="<?= htmlspecialchars($edit_slide['title'] ?? 'Banner Slide') ?>">
                        <input type="hidden" name="subtitle" value="<?= htmlspecialchars($edit_slide['subtitle'] ?? '') ?>">
                        <input type="hidden" name="badge_text" value="<?= htmlspecialchars($edit_slide['badge_text'] ?? '') ?>">
                        <input type="hidden" name="cta_text" value="<?= htmlspecialchars($edit_slide['cta_text'] ?? '') ?>">
                        <input type="hidden" name="cta_url" value="<?= htmlspecialchars($edit_slide['cta_url'] ?? '') ?>">
                        <?= CSRF::tokenField() ?>
                        <?php if ($edit_slide): ?>
                            <input type="hidden" name="slide_id" value="<?= $edit_slide['id'] ?>">
                        <?php endif; ?>

                        <div class="admin-grid" style="display: grid; grid-template-columns: 2fr 1fr; gap: 20px; margin-bottom: 20px;">
                            <div class="input-group">
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #cbd5e1; margin-bottom: 8px;">
                                    Select Slider Image <?= $edit_slide ? '(Leave blank to keep existing)' : '<span style="color: #ef4444;">*</span>' ?>
                                </label>
                                <input type="file" name="image" class="input-field" accept="image/*" <?= $edit_slide ? '' : 'required' ?> style="padding: 10px;">
                                <small style="color: #64748b; font-size: 11px; margin-top: 4px; display: block;">Recommended ratio: 16:9 (e.g. 1920x1080 WebP, PNG, JPG)</small>
                            </div>

                            <div class="input-group">
                                <label style="display: block; font-size: 13px; font-weight: 600; color: #cbd5e1; margin-bottom: 8px;">Sort Order</label>
                                <input type="number" name="sort_order" class="input-field" value="<?= htmlspecialchars($edit_slide['sort_order'] ?? '0') ?>">
                            </div>
                        </div>

                        <?php if ($edit_slide && !empty($edit_slide['image_path'])): ?>
                            <div style="margin-bottom: 20px; padding: 12px; background: rgba(15, 23, 42, 0.6); border-radius: 10px; border: 1px solid rgba(255,255,255,0.06); display: flex; align-items: center; gap: 15px;">
                                <img src="<?= base_url(htmlspecialchars($edit_slide['image_path'])) ?>" style="height: 70px; border-radius: 6px; object-fit: cover;">
                                <div>
                                    <span style="font-size: 12px; color: #cbd5e1; font-weight: 600; display: block;">Current Image:</span>
                                    <code style="font-size: 11px; color: #94a3b8;"><?= htmlspecialchars($edit_slide['image_path']) ?></code>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div style="display:flex; gap:12px; margin-top: 20px;">
                            <button type="submit" name="<?= $edit_slide ? 'edit_hero_slide' : 'add_hero_slide' ?>" class="login-btn" style="width: auto; padding: 12px 28px; font-size: 14px; font-weight: 700; border-radius: 10px; display: inline-flex; align-items: center; gap: 8px;">
                                <i class="fas fa-<?= $edit_slide ? 'check-circle' : 'cloud-upload-alt' ?>"></i>
                                <?= $edit_slide ? 'Update Slider Image' : 'Upload Slider Image' ?>
                            </button>
                            <?php if ($edit_slide): ?>
                                <a href="?tab=hero_slides" class="login-btn" style="background: transparent; border: 1px solid #334155; text-decoration: none; width: auto; padding: 12px 24px; color: #cbd5e1;">Cancel Edit</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <!-- Uploaded Slides Grid -->
                <h4 style="margin-bottom: 20px; color: #fff; font-size: 17px; font-weight: 700;">Uploaded Hero Slides (<?= count($hero_slides) ?>)</h4>
                <?php if (empty($hero_slides)): ?>
                    <div class="cms-card" style="text-align: center; padding: 50px 20px; background: rgba(30, 41, 59, 0.2); border: 1px dashed rgba(255,255,255,0.1);">
                        <i class="fas fa-images" style="font-size: 40px; color: #64748b; margin-bottom: 15px;"></i>
                        <p style="color: #94a3b8; margin: 0;">No hero slides uploaded yet. Fill out the form above to upload your first slider image.</p>
                    </div>
                <?php else: ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 20px; margin-bottom: 40px;">
                        <?php foreach ($hero_slides as $index => $slide): ?>
                            <div class="cms-card" style="background: rgba(30, 41, 59, 0.35); border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 14px; overflow: hidden; padding: 0; display: flex; flex-direction: column;">
                                <div style="position: relative; aspect-ratio: 16/9; width: 100%; background: #090d16; overflow: hidden;">
                                    <?php if (!empty($slide['image_path'])): ?>
                                        <img src="<?= base_url(htmlspecialchars($slide['image_path'])) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                    <?php else: ?>
                                        <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: #64748b;">No Image</div>
                                    <?php endif; ?>
                                    <span style="position: absolute; top: 10px; left: 10px; background: rgba(99, 102, 241, 0.9); color: #fff; font-size: 10px; font-weight: 700; padding: 4px 10px; border-radius: 50px; text-transform: uppercase;">Slide #<?= $index + 1 ?></span>
                                    <span style="position: absolute; top: 10px; right: 10px; background: rgba(0,0,0,0.6); color: #cbd5e1; font-size: 11px; padding: 3px 8px; border-radius: 6px;">Order: <?= $slide['sort_order'] ?></span>
                                </div>
                                <div style="padding: 14px; flex: 1; display: flex; align-items: center; justify-content: space-between;">
                                    <span style="font-size: 12px; color: #cbd5e1; font-weight: 600;">Sort Order: <?= $slide['sort_order'] ?></span>
                                    <div style="display: flex; gap: 12px; align-items: center;">
                                        <a href="?tab=hero_slides&edit_slide=<?= $slide['id'] ?>" style="color: var(--primary); font-size: 15px;" title="Edit Slide">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="" method="POST" onsubmit="return confirm('Permanently delete this slide?');" style="margin: 0;">
                                            <input type="hidden" name="tab" value="hero_slides">
                                            <input type="hidden" name="slide_id" value="<?= $slide['id'] ?>">
                                            <?= CSRF::tokenField() ?>
                                            <button type="submit" name="delete_hero_slide" style="background: none; border: none; color: #ef4444; cursor: pointer; font-size: 15px;" title="Delete Slide">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php elseif ($active_tab === 'testimonials'): ?>
                <h3>Manage Client Testimonials</h3>
                <p style="color: var(--text-muted); margin-bottom: 25px;">Add or remove customer reviews and testimonials appearing on the homepage.</p>

                <!-- Export & Import Testimonials Panel -->
                <div style="display: flex; gap: 15px; margin-bottom: 30px; flex-wrap: wrap;">
                    <div class="cms-card" style="flex: 1; min-width: 250px; background: rgba(255,255,255,0.02); display: flex; align-items: center; justify-content: space-between; padding: 20px; border: 1px solid rgba(255,255,255,0.05);">
                        <div>
                            <h4 style="margin-bottom: 5px;">Export Testimonials</h4>
                            <p style="color: var(--text-muted); font-size: 12px; line-height: 1.4;">Save current testimonials list to a JSON file.</p>
                        </div>
                        <a href="?action=export_testimonials" class="login-btn" style="text-decoration: none; text-align: center; font-size: 13px; padding: 10px 20px; width: auto;"><i class="fas fa-download" style="margin-right: 6px;"></i> Export</a>
                    </div>

                    <div class="cms-card" style="flex: 1.5; min-width: 320px; background: rgba(255,255,255,0.02); padding: 20px; border: 1px solid rgba(255,255,255,0.05);">
                        <h4 style="margin-bottom: 5px;">Import Testimonials</h4>
                        <p style="color: var(--text-muted); font-size: 12px; margin-bottom: 12px; line-height: 1.4;">Upload a previously exported testimonials JSON file.</p>
                        <form action="" method="POST" enctype="multipart/form-data" style="display: flex; align-items: center; gap: 15px; flex-wrap: wrap; margin: 0;">
                            <input type="hidden" name="tab" value="testimonials">
                            <?= CSRF::tokenField() ?>
                            <input type="file" name="import_file" required accept=".json" class="input-field" style="padding: 6px; font-size: 12px; flex: 1; min-width: 150px;">
                            <label style="display: inline-flex; align-items: center; gap: 6px; font-size: 12px; color: #cbd5e1; cursor: pointer; user-select: none;">
                                <input type="checkbox" name="clear_existing" value="1" checked style="width: auto;"> Clear list
                            </label>
                            <button type="submit" name="import_testimonials" class="login-btn" style="font-size: 13px; padding: 10px 20px; width: auto;"><i class="fas fa-upload" style="margin-right: 6px;"></i> Import</button>
                        </form>
                    </div>
                </div>

                <div class="cms-card" style="margin-bottom: 30px; background: rgba(255,255,255,0.02);">
                    <?php 
                        $edit_t = null;
                        if(isset($_GET['edit_t'])) {
                            $edit_t = $db->fetchOne("SELECT * FROM landing_testimonials WHERE id = ?", [$_GET['edit_t']]);
                        }
                    ?>
                    <h4 style="margin-bottom: 20px;"><?= $edit_t ? 'Edit Testimonial' : 'Add New Testimonial' ?></h4>
                    <form action="" method="POST">
                        <input type="hidden" name="tab" value="testimonials">
                        <?= CSRF::tokenField() ?>
                        <?php if($edit_t): ?>
                            <input type="hidden" name="testimonial_id" value="<?= $edit_t['id'] ?>">
                        <?php endif; ?>

                        <div class="admin-grid" style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 15px;">
                            <div class="input-group">
                                <label>Client Name</label>
                                <input type="text" name="name" class="input-field" required value="<?= htmlspecialchars($edit_t['name'] ?? '') ?>" placeholder="e.g. মোঃ আশরাফুল আলম">
                            </div>
                            <div class="input-group">
                                <label>Designation & Company</label>
                                <input type="text" name="designation" class="input-field" required value="<?= htmlspecialchars($edit_t['designation'] ?? '') ?>" placeholder="e.g. স্বত্বাধিকারী, স্পিডলিংক ইন্টারনেট">
                            </div>
                        </div>
                        <div class="input-group">
                            <label>Testimonial Quote</label>
                            <textarea name="quote" class="input-field" rows="4" required placeholder="Write the testimonial text here..."><?= htmlspecialchars($edit_t['quote'] ?? '') ?></textarea>
                        </div>
                        <div class="input-group">
                            <label>Sort Order</label>
                            <input type="number" name="sort_order" class="input-field" value="<?= htmlspecialchars($edit_t['sort_order'] ?? '0') ?>">
                        </div>
                        
                        <div style="display: flex; gap: 10px;">
                            <button type="submit" name="<?= $edit_t ? 'edit_testimonial' : 'add_testimonial' ?>" class="login-btn">
                                <?= $edit_t ? 'Update Testimonial' : 'Add Testimonial' ?>
                            </button>
                            <?php if($edit_t): ?>
                                <a href="cms_testimonials.php" class="login-btn" style="background: transparent; border: 1px solid #334155; text-decoration: none; text-align: center;">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                <h4 style="margin-bottom: 15px;">Existing Testimonials</h4>
                <?php if (empty($testimonials)): ?>
                    <p style="color: var(--text-muted);">No testimonials added yet.</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <?php foreach ($testimonials as $t): ?>
                            <div class="cms-card" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: flex-start;">
                                <div style="flex: 1; padding-right: 20px;">
                                    <p style="font-size: 15px; color: #cbd5e1; font-style: italic; margin-bottom: 15px;">"<?= htmlspecialchars($t['quote']) ?>"</p>
                                    <strong style="color: var(--primary); display: block;"><?= htmlspecialchars($t['name']) ?></strong>
                                    <span style="font-size: 13px; color: var(--text-muted);"><?= htmlspecialchars($t['designation']) ?></span>
                                    <div style="margin-top: 10px;"><small style="color: #64748b;">Order: <?= $t['sort_order'] ?></small></div>
                                </div>
                                <div style="display: flex; gap: 15px; align-items: center;">
                                    <a href="?tab=testimonials&edit_t=<?= $t['id'] ?>" style="color: var(--primary); font-size: 16px;"><i class="fas fa-edit"></i></a>
                                    <form action="" method="POST" onsubmit="return confirm('Delete this testimonial?');" style="margin: 0;">
                                        <input type="hidden" name="tab" value="testimonials">
                                        <input type="hidden" name="testimonial_id" value="<?= $t['id'] ?>">
                                        <?= CSRF::tokenField() ?>
                                        <button type="submit" name="delete_testimonial" style="background: none; border: none; color: #ef4444; cursor: pointer; font-size: 16px;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>
</body>

</html>
