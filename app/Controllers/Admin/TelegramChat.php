<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use Exception;

class TelegramChat extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $request = $this->request;

        $success = null;
        $error = null;
        $edit_id = $request->getGet('edit');
        $edit_faq = null;

        // Auto-create FAQ table if not exists
        try {
            $db->query("CREATE TABLE IF NOT EXISTS telegram_faqs (
                id INT AUTO_INCREMENT PRIMARY KEY,
                keyword VARCHAR(255) NOT NULL UNIQUE,
                answer TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

            $countRow = $db->query("SELECT COUNT(*) as cnt FROM telegram_faqs")->getRowArray();
            if ($countRow && $countRow['cnt'] == 0) {
                $defaults = [
                    [
                        'keyword' => 'package',
                        'answer'  => "📦 *আমাদের ইন্টারনেট প্যাকেজসমূহ*:\n\n▪️ Premium Plan - ৳৫০০.০০ / মাস\n▪️ Standard Plan - ৳১৫০.০০ / মাস\n▪️ Silver Plan - ৳১০০.০০ / ১৫ দিন\n\nপছন্দের প্যাকেজটি কিনতে বা অ্যাক্টিভেট করতে আমাদের সাপোর্ট প্যানেলে লগইন করুন অথবা সরাসরি আমাদের সাথে যোগাযোগ করুন।"
                    ],
                    [
                        'keyword' => 'payment',
                        'answer'  => "💳 *পেমেন্ট পদ্ধতি*:\n\nআপনি বিকাশ, রকেট, নগদ বা অনলাইন গেটওয়ের মাধ্যমে অটোমেটিক পেমেন্ট করতে পারবেন।\n১. কাস্টমার প্যানেলে লগইন করুন।\n২. *Recharge* বা *Buy Package* অপশনে যান।\n৩. আপনার পছন্দের গেটওয়ে সিলেক্ট করে পেমেন্ট সম্পন্ন করুন।"
                    ],
                    [
                        'keyword' => 'support',
                        'answer'  => "📞 *কাস্টমার সাপোর্ট*:\n\nযেকোনো প্রযুক্তিগত সমস্যা বা জিজ্ঞাসার জন্য আমাদের হেল্পলাইনে যোগাযোগ করতে পারেন।\n▪️ *সাপোর্ট টিকিট:* কাস্টমার প্যানেলে লগইন করে একটি নতুন টিকিট ওপেন করুন।\n▪️ *সরাসরি কথা বলতে:* আমাদের মেইন সাপোর্ট নম্বরে কল করুন।"
                    ],
                    [
                        'keyword' => 'default',
                        'answer'  => "👋 *NUR-LAB ISP সাপোর্ট বটের পক্ষ থেকে স্বাগতম!*\n\nআমি আপনাকে নিচে দেওয়া বিষয়গুলোতে সাহায্য করতে পারি:\n🔹 আমাদের প্যাকেজের রেট জানতে **`প্যাকেজ`** লিখুন।\n🔹 পেমেন্ট করার নিয়ম জানতে **`পেমেন্ট`** লিখুন।\n🔹 আমাদের সাথে সরাসরি যোগাযোগের জন্য **`সাপোর্ট`** লিখুন।\n\nআপনার যেকোনো প্রশ্ন এখানে টাইপ করতে পারেন।"
                    ],
                    [
                        'keyword' => 'speed',
                        'answer'  => "⚡ *স্পিড সংক্রান্ত তথ্য*:\n\nআপনার ইন্টারনেটের স্পিড সঠিক আছে কিনা পরীক্ষা করতে ব্রাউজারে [Fast.com](https://fast.com) অথবা [Speedtest.net](https://speedtest.net) ব্যবহার করুন। বাফার বা স্পিড স্লো হলে রাউটারটি ৫ মিনিটের জন্য বন্ধ করে আবার চালু করুন।"
                    ],
                    [
                        'keyword' => 'price',
                        'answer'  => "💰 *প্যাকেজ ও মূল্য তালিকা*:\n\nআমাদের রেগুলার প্যাকেজ শুরু হয়েছে ৳১৫০ থেকে ৳৫০০ টাকা পর্যন্ত। আপনার এরিয়ার কাভারেজ এবং প্যাকেজের দাম সম্পর্কে বিস্তারিত জানতে আপনার নাম ও ঠিকানা লিখে আমাদের মেসেজ করুন অথবা **`package`** লিখে নেন।"
                    ]
                ];
                foreach ($defaults as $item) {
                    $db->query("INSERT INTO telegram_faqs (keyword, answer) VALUES (?, ?)", [$item['keyword'], $item['answer']]);
                }
            }
        } catch (\Throwable $e) {}

        // Handle Form Submissions
        if ($request->getMethod() === 'post') {
            if ($request->getPost('save_telegram') !== null) {
                $settings = [
                    'telegram_status'    => $request->getPost('telegram_status') ?? 'off',
                    'telegram_bot_token' => trim($request->getPost('telegram_bot_token') ?? ''),
                    'telegram_chat_id'   => trim($request->getPost('telegram_chat_id') ?? ''),
                    'telegram_username'  => trim($request->getPost('telegram_username') ?? '')
                ];

                foreach ($settings as $key => $val) {
                    $chk = $db->table('settings')->where('setting_key', $key)->get()->getRowArray();
                    if ($chk) {
                        $db->table('settings')->where('setting_key', $key)->update(['setting_value' => $val]);
                    } else {
                        $db->table('settings')->insert(['setting_key' => $key, 'setting_value' => $val]);
                    }
                }
                return redirect()->to(base_url('admin/telegram-chat'))->with('success', 'Telegram Bot settings saved successfully!');
            } elseif ($request->getPost('setup_webhook') !== null) {
                $bot_token = trim($request->getPost('telegram_bot_token') ?? '');
                if (empty($bot_token)) {
                    $error = "Bot Token is required to setup Webhook.";
                } else {
                    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
                    $webhook_url = $protocol . $_SERVER['HTTP_HOST'] . '/api/telegram_webhook.php';
                    $url = "https://api.telegram.org/bot" . urlencode($bot_token) . "/setWebhook?url=" . urlencode($webhook_url);

                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $url);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                    $response = curl_exec($ch);
                    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);

                    if ($http_code === 200) {
                        $res_data = json_decode($response, true);
                        if ($res_data && $res_data['ok']) {
                            $success = "Webhook registered successfully: " . esc($webhook_url);
                        } else {
                            $error = "Telegram Error: " . ($res_data['description'] ?? 'Unknown error');
                        }
                    } else {
                        $error = "Failed to communicate with Telegram. HTTP Status: " . $http_code;
                    }
                }
            } elseif ($request->getPost('test_bot') !== null) {
                $bot_token = trim($request->getPost('telegram_bot_token') ?? '');
                $chat_id   = trim($request->getPost('telegram_chat_id') ?? '');

                if (empty($bot_token) || empty($chat_id)) {
                    $error = "Bot Token and Chat ID are required for testing.";
                } else {
                    $message = "🤖 *NUR-LAB ISP Telegram Chat Test*\n\nYour Bot & Settings are successfully configured! ✅";
                    $url = "https://api.telegram.org/bot" . urlencode($bot_token) . "/sendMessage";
                    $post_fields = [
                        'chat_id'    => $chat_id,
                        'text'       => $message,
                        'parse_mode' => 'Markdown'
                    ];

                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $url);
                    curl_setopt($ch, CURLOPT_POST, TRUE);
                    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_fields));
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, TRUE);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, FALSE);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                    $response = curl_exec($ch);
                    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);

                    if ($http_code === 200) {
                        $res_data = json_decode($response, true);
                        if ($res_data && $res_data['ok']) {
                            $success = "Test message sent successfully to Chat ID: " . esc($chat_id);
                        } else {
                            $error = "Telegram Error: " . ($res_data['description'] ?? 'Unknown error');
                        }
                    } else {
                        $error = "Failed to send message. HTTP Status: " . $http_code;
                    }
                }
            } elseif ($request->getPost('save_faq') !== null) {
                $keyword = trim(strtolower($request->getPost('keyword') ?? ''));
                $answer  = trim($request->getPost('answer') ?? '');
                $faq_id  = $request->getPost('faq_id');

                if (empty($keyword) || empty($answer)) {
                    $error = "Keyword and Answer template are required.";
                } else {
                    try {
                        if (!empty($faq_id)) {
                            $db->query("UPDATE telegram_faqs SET keyword = ?, answer = ? WHERE id = ?", [$keyword, $answer, $faq_id]);
                            return redirect()->to(base_url('admin/telegram-chat'))->with('success', 'Auto-responder rule updated successfully!');
                        } else {
                            $db->query("INSERT INTO telegram_faqs (keyword, answer) VALUES (?, ?)", [$keyword, $answer]);
                            return redirect()->to(base_url('admin/telegram-chat'))->with('success', 'Auto-responder rule added successfully!');
                        }
                    } catch (Exception $e) {
                        $error = "Failed to save rule. Keyword must be unique.";
                    }
                }
            }
        }

        // Delete FAQ Rule
        if ($request->getGet('delete') !== null) {
            $del_id = (int)$request->getGet('delete');
            $db->query("DELETE FROM telegram_faqs WHERE id = ?", [$del_id]);
            return redirect()->to(base_url('admin/telegram-chat'))->with('success', 'Rule deleted successfully');
        }

        // Fetch existing edit FAQ
        if ($edit_id) {
            $edit_faq = $db->query("SELECT * FROM telegram_faqs WHERE id = ?", [$edit_id])->getRowArray();
        }

        // Fetch all settings
        $settings_rows = $db->query("SELECT * FROM settings WHERE setting_key LIKE 'telegram_%'")->getResultArray();
        $telegram_settings = [];
        foreach ($settings_rows as $row) {
            $telegram_settings[$row['setting_key']] = $row['setting_value'];
        }

        // Fetch all FAQs
        $faqs = $db->query("SELECT * FROM telegram_faqs ORDER BY id DESC")->getResultArray();

        $all_settings = [];
        try {
            $all_settings_rows = $db->table('settings')->get()->getResultArray();
            foreach ($all_settings_rows as $row) {
                if (isset($row['setting_key'])) {
                    $all_settings[$row['setting_key']] = $row['setting_value'];
                }
            }
        } catch (\Throwable $e) {}

        $data = [
            'settings'          => $all_settings,
            'telegram_settings' => $telegram_settings,
            'faqs'              => $faqs,
            'edit_faq'          => $edit_faq,
            'success'           => $success ?? session()->getFlashdata('success'),
            'error'             => $error ?? session()->getFlashdata('error'),
        ];

        return view('admin/telegram_chat/index', $data);
    }
}

