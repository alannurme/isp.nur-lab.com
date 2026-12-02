<?php
$fav_ver = $fav_ver ?? '2.0';
$css_ver = $css_ver ?? '2.0';
$site_name = $site_name ?? 'NUR-LAB ISP';
$primary_color = $primary_color ?? '#3b82f6';
$logo_path = $logo_path ?? 'assets/img/logo.png';
$favicon_path = $favicon_path ?? 'assets/img/favicon.png';
$seo_title = $seo_title ?? ('Best ISP Software Bangladesh | ' . $site_name);
$seo_desc = $seo_desc ?? 'Bangladesh #1 MikroTik billing and ISP management software.';
$seo_keys = $seo_keys ?? '';
$landing_services = $landing_services ?? [];
$packages = $packages ?? [];
$package_features = $package_features ?? [];
$db_faqs = $db_faqs ?? [];
$landing_testimonials = $landing_testimonials ?? [];
$demo_slides = $demo_slides ?? [];
$hero_slides = $hero_slides ?? [];
$db_features = $db_features ?? [];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($seo_title) ?></title>

    <!-- Google Search Console Verification -->
    <meta name="google-site-verification" content="FRF6g05K3gg5o24gs4roNLVFy9KGiHAVZi0B6nwFnYc">
    
    <!-- SEO Meta Tags - Optimized for Google Ranking -->
    <meta name="description" content="<?= htmlspecialchars($seo_desc) ?>">
    <meta name="keywords" content="<?= htmlspecialchars(!empty($seo_keys) ? $seo_keys : 'MikroTik configuration service, mikrotik router configuration bd, mikrotik pppoe server setup, mikrotik hotspot configuration, mikrotik dual wan load balancing, mikrotik bonding configuration, mikrotik firewall setup, mikrotik vlan configuration, mikrotik queue tree bandwidth management, mikrotik log server setup, mikrotik VPN server setup, mikrotik routeros v7 configuration, mikrotik FastTrack bypass setup, mikrotik failover configuration, NOC support service Bangladesh, NOC support, NOC support for ISP, network operation center support, BGP configuration mikrotik, OSPF routing configuration, ISP network troubleshooting, olt configuration service, cisco router NOC support, ISP network monitoring service, mikrotik bandwidth management setup, remote NOC support Bangladesh, isp network engineer service, free isp billing software, free mikrotik billing software, free isp management software, free pppoe billing software, free hotspot billing software, free mikrotik user manager alternative, free isp software bangladesh, free broadband billing software, free radius server billing, free isp CRM software, free isp billing script, free wifi billing software, free isp demo software, free trial isp billing software, ISP software Bangladesh, MikroTik billing software, PPPoE billing system, Hotspot billing software, ISP management software, MikroTik ISP software, isp billing software, internet service provider billing software, mikrotik software bangladesh, isp software price in bangladesh, best isp software bangladesh 2026, isp accounting software, reseller billing software, mikrotik bandwidth management, nur lab isp, isp customer portal, bkash auto payment isp, nagad auto payment isp, isp auto billing system, mikrotik hotspot voucher print, pppoe server billing software, broadband billing software bangladesh, isp CRM software, isp ERP software bangladesh, local isp management software, isp billing script, mikrotik radius server billing, isp management panel, cloud isp billing software, starlink isp billing software, starlink internet business software, starlink mikrotik billing, starlink hotspot billing software, starlink pppoe billing system, starlink satellite internet sharing software, starlink bandwidth management mikrotik, starlink wifi voucher system, starlink isp business in bangladesh, rural isp billing software starlink, wireless isp software, cable internet billing software, isp account management system, isp inventory management software, isp radius billing solution, isp fiber management software, isp network monitoring tool, isp daily collection app, isp mobile app for customer, isp billing app bangladesh, isp payment gateway integration, mikrotik auto disconnect script, mikrotik user expiry script, isp voucher print software, isp recharge card generator, isp monthly subscription software, মাইক্রোটিক কনফিগারেশন সার্ভিস, মাইক্রোটিক রাউটার সেটআপ, মাইক্রোটিক পিপিএইচপিই সার্ভার সেটআপ, মাইক্রোটিক হটস্পট সেটআপ, মাইক্রোটিক লোড ব্যালেন্সিং, মাইক্রোটিক ফায়ারওয়াল কনফিগারেশন, মাইক্রোটিক ভিল্যান কনফিগারেশন, মাইক্রোটিক এনওসি সাপোর্ট, আইএসপি নেটওয়ার্ক সাপোর্ট, ২৪/৭ এনওসি সাপোর্ট, ওএলটি কনফিগারেশন, বিজিপি কনফিগারেশন বাংলাদেশ, ফ্রী আইএসপি সফটওয়্যার, ফ্রি মাইক্রোটিক বিলিং সফটওয়্যার, ফ্রি ইন্টারনেট বিলিং সফটওয়্যার, ফ্রি আইএসপি ম্যানেজমেন্ট সিস্টেম, ফ্রী হটস্পট ভাউচার সফটওয়্যার, ফ্রী পিপিপিওই বিলিং, ফ্রি ওয়াইফাই বিলিং সফটওয়্যার, ফ্রি আইএসপি সফটওয়্যার ট্রায়াল, আইএসপি সফটওয়্যার, মাইক্রোটিক বিলিং সফটওয়্যার, আইএসপি বিলিং সিস্টেম বাংলাদেশ, পিপিপিওই বিলিং, হটস্পট ভাউচার সফটওয়্যার, স্টা লিংক বিলিং সফটওয়্যার, স্টারলিংক ব্রডব্যান্ড বিলিং, স্টারলিংক ইন্টারনেট ব্যবসায় সফটওয়্যার, স্টারলিংক মাইক্রোটিক ভাউচার, মাইক্রোটিক রাউটার বিলিং সফটওয়্যার, ইন্টারনেট বিলিং সফটওয়্যার, অটো বিকাশ বিলিং আইএসপি, কাস্টমার বিলিং সফটওয়্যার বাংলাদেশ, আইএসপি সফটওয়্যার দাম, বাংলাদেশের সেরা আইএসপি সফটওয়্যার, অনলাইন ইন্টারনেট বিলিং, ব্রডব্যান্ড বিলিং সফটওয়্যার, আইএসপি ম্যানেজমেন্ট সিস্টেম, মাইক্রোটিক ব্যান্ডউইথ ম্যানেজমেন্ট, ডিশ ও ইন্টারনেট বিলিং সফটওয়্যার, ওয়াইফাই বিলিং সফটওয়্যার, ভাউচার তৈরি সফটওয়্যার') ?>">
    <meta name="author" content="<?= htmlspecialchars($site_name) ?>">
    <meta name="robots" content="index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
    <meta name="geo.region" content="BD">
    <meta name="geo.placename" content="Dhaka, Bangladesh">
    <meta name="theme-color" content="<?= $primary_color ?>">
    <link rel="canonical" href="https://<?= $_SERVER['HTTP_HOST'] ?>/">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:title" content="Best MikroTik Billing &amp; ISP Management Software in Bangladesh | <?= htmlspecialchars($site_name) ?>">
    <meta property="og:description" content="Automate your ISP business with MikroTik integration, automated bKash/Nagad billing, reseller panels, and 24/7 client monitoring. Trusted by 500+ ISPs across Bangladesh.">
    <meta property="og:url" content="https://<?= $_SERVER['HTTP_HOST'] ?>/">
    <meta property="og:image" content="https://<?= $_SERVER['HTTP_HOST'] ?>/assets/img/og-image.png">
    <meta property="og:site_name" content="<?= htmlspecialchars($site_name) ?>">
    <meta property="og:locale" content="en_US">
    <meta property="og:locale:alternate" content="bn_BD">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="Best MikroTik Billing &amp; ISP Management Software | <?= htmlspecialchars($site_name) ?>">
    <meta name="twitter:description" content="Complete ISP automation solution with MikroTik API integration, automated billing, and live traffic graphs.">
    <meta name="twitter:image" content="https://<?= $_SERVER['HTTP_HOST'] ?>/assets/img/twitter-card.png">

    <!-- Structured Data (JSON-LD) 1: Organization & Website -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "WebSite",
      "name": "<?= htmlspecialchars($site_name) ?>",
      "url": "https://<?= $_SERVER['HTTP_HOST'] ?>/",
      "potentialAction": {
        "@type": "SearchAction",
        "target": "https://<?= $_SERVER['HTTP_HOST'] ?>/services.php?q={search_term_string}",
        "query-input": "required name=search_term_string"
      }
    }
    </script>

    <!-- Structured Data (JSON-LD) 2: Software Application -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "SoftwareApplication",
      "name": "<?= htmlspecialchars($site_name) ?>",
      "alternateName": "MikroTik Billing and ISP Management System",
      "applicationCategory": "BusinessApplication",
      "applicationSubCategory": "Networking & Telecommunications Software",
      "operatingSystem": "Web, Windows, macOS, Linux, Android, iOS",
      "offers": {
        "@type": "AggregateOffer",
        "priceCurrency": "BDT",
        "lowPrice": "500",
        "highPrice": "5000",
        "offerCount": "<?= count($packages) ?>",
        "availability": "https://schema.org/InStock",
        "priceValidUntil": "<?= date('Y-12-31', strtotime('+1 year')) ?>"
      },
      "aggregateRating": {
        "@type": "AggregateRating",
        "ratingValue": "4.9",
        "reviewCount": "<?= max(248, count($landing_testimonials) * 12 + 48) ?>",
        "bestRating": "5",
        "worstRating": "1"
      },
      "description": "Best ISP management software in Bangladesh. Complete MikroTik billing system with PPPoE and Hotspot management, automated bKash/Nagad billing, real-time bandwidth monitoring, reseller panel, and customer self-service portal.",
      "featureList": [
        "MikroTik RouterOS Live Sync",
        "Automated bKash / Nagad / Card Payment Gateways",
        "PPPoE User Management & Bandwidth Control",
        "Hotspot Voucher Generator & Print System",
        "Real-Time Live Traffic & Graph Monitoring",
        "SMS Notification & Automatic Reminders",
        "Reseller Portal & Sub-Zone Management",
        "Customer Self-Care Mobile App & Portal",
        "Multi-Tenant ISP Architecture",
        "Support Ticket & Helpdesk System"
      ],
      "screenshot": "https://<?= $_SERVER['HTTP_HOST'] ?>/assets/img/dashboard_mockup.png",
      "softwareVersion": "3.5",
      "provider": {
        "@type": "Organization",
        "name": "<?= htmlspecialchars($site_name) ?>",
        "url": "https://<?= $_SERVER['HTTP_HOST'] ?>/",
        "logo": "https://<?= $_SERVER['HTTP_HOST'] ?>/<?= $logo_url ?>",
        "address": {
          "@type": "PostalAddress",
          "addressCountry": "BD",
          "addressRegion": "Dhaka, Bangladesh"
        }
        <?php if (!empty($settings['contact_phone'])): ?>,
        "telephone": "<?= $settings['contact_phone'] ?>"
        <?php endif; ?>
        <?php if (!empty($settings['contact_email'])): ?>,
        "email": "<?= $settings['contact_email'] ?>"
        <?php endif; ?>
      }
    }
    </script>
    
    <!-- Structured Data (JSON-LD) 3: FAQ Page Schema for Rich Snippets -->
    <?php if (!empty($db_faqs)): ?>
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "FAQPage",
      "mainEntity": [
        <?php foreach (array_slice($db_faqs, 0, 6) as $index => $faq): ?>
        {
          "@type": "Question",
          "name": "<?= htmlspecialchars($faq['question'] ?? $faq['q']) ?>",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "<?= htmlspecialchars($faq['answer'] ?? $faq['a']) ?>"
          }
        }<?= $index < min(5, count($db_faqs) - 1) ? ',' : '' ?>
        <?php endforeach; ?>
      ]
    }
    </script>
    <?php endif; ?>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&family=Inter:wght@400;600;700&family=Noto+Sans+Bangla:wght@400;600;700&family=Noto+Serif+Bangla:wght@400;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;600;700&family=Inter:wght@400;600;700&family=Noto+Sans+Bangla:wght@400;600;700&family=Noto+Serif+Bangla:wght@400;600;700&display=swap"></noscript>
    <!-- Icons -->
    <link rel="stylesheet" href="<?= base_url('assets/fontawesome/css/all.min.css') ?>">

    <!-- Favicon & App Icons -->
    <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url(htmlspecialchars($favicon_path)) ?>?v=<?= $fav_ver ?>">
    <link rel="icon" type="image/png" sizes="16x16" href="<?= base_url(htmlspecialchars($favicon_path)) ?>?v=<?= $fav_ver ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= base_url(htmlspecialchars($favicon_path)) ?>?v=<?= $fav_ver ?>">
    
    <!-- Logo for Search Engines -->
    <link rel="image_src" href="<?= base_url(htmlspecialchars($logo_path)) ?>">

    <!-- Custom CSS Preload -->
    <link rel="preload" href="<?= base_url('assets/css/landing_premium.css?v=' . $css_ver . '_vpn') ?>" as="style">
    <link rel="stylesheet" href="<?= base_url('assets/css/landing_premium.css?v=' . $css_ver . '_vpn') ?>">

    <style>
        :root {
            --primary:
                <?php echo $primary_color; ?>
            ;
            --primary-glow:
                <?php echo $primary_color . '66'; ?>
            ;
            --step-accent: #10b981;
            --step-accent-glow: rgba(16, 185, 129, 0.15);
        }

        /* Dropdown Navigation Menu */
        .nav-dropdown {
            position: relative;
            display: inline-block;
        }

        .dropdown-trigger {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            cursor: pointer;
            text-decoration: none;
            color: #cbd5e1;
            font-weight: 600;
            font-size: 14px;
            padding: 6px 0;
            transition: var(--transition);
        }

        .dropdown-trigger::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 0;
            height: 2px;
            background: linear-gradient(90deg, var(--primary), #a855f7);
            transition: width 0.3s ease;
            border-radius: 2px;
        }

        .dropdown-trigger:hover::after {
            width: 100%;
        }

        .dropdown-trigger:hover {
            color: #fff;
        }

        .dropdown-menu {
            position: absolute;
            top: calc(100% + 12px);
            left: 50%;
            transform: translateX(-50%) translateY(10px);
            background: rgba(15, 23, 42, 0.95) !important;
            backdrop-filter: blur(16px) !important;
            -webkit-backdrop-filter: blur(16px) !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
            border-radius: 16px;
            padding: 12px;
            width: 220px;
            display: flex;
            flex-direction: column;
            gap: 4px;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.5);
            z-index: 1010;
        }

        .dropdown-menu a {
            display: flex !important;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            color: var(--text-muted) !important;
            font-size: 14px;
            font-weight: 500;
            border-radius: 10px;
            transition: var(--transition);
            text-decoration: none;
            text-align: left;
        }

        .dropdown-menu a i {
            font-size: 14px;
            width: 16px;
            text-align: center;
            color: var(--primary);
            transition: var(--transition);
        }

        .dropdown-menu a:hover {
            background: rgba(255, 255, 255, 0.05) !important;
            color: var(--primary) !important;
        }

        .dropdown-menu a:hover i {
            transform: scale(1.1);
        }

        /* Show on Hover for Desktop */
        @media (min-width: 993px) {
            .nav-dropdown:hover .dropdown-menu {
                opacity: 1;
                visibility: visible;
                transform: translateX(-50%) translateY(0);
            }

            .nav-dropdown:hover .dropdown-trigger i {
                transform: rotate(180deg);
                color: var(--primary);
            }
        }
        
        /* Mobile Dropdown styles */
        @media (max-width: 992px) {
            .nav-dropdown {
                width: 100%;
                text-align: center;
            }
            .dropdown-trigger {
                width: 100%;
                justify-content: center;
                gap: 8px;
                padding: 10px 0;
            }
            .dropdown-menu {
                position: static !important;
                transform: none !important;
                width: 100% !important;
                background: rgba(255, 255, 255, 0.02) !important;
                border: 1px solid rgba(255, 255, 255, 0.04) !important;
                box-shadow: none !important;
                padding: 8px !important;
                opacity: 1 !important;
                visibility: visible !important;
                display: none;
                margin-top: 5px;
            }
            .dropdown-menu a {
                justify-content: center;
                text-align: center;
            }
            .nav-dropdown.active .dropdown-menu {
                display: flex !important;
            }
            .nav-dropdown.active .dropdown-trigger i {
                transform: rotate(180deg);
            }
        }

        /* Interactive Network Sim Styles */
        .network-interactive-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 30px;
            align-items: start;
            margin-top: 40px;
        }
        @media (min-width: 992px) {
            .network-interactive-grid {
                grid-template-columns: 1fr 340px;
            }
        }
        .topo-svg-container {
            background: rgba(17, 24, 39, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: inset 0 0 40px rgba(0, 0, 0, 0.3);
        }
        .topo-card-interactive {
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .topo-card-interactive:hover {
            filter: brightness(1.3);
        }
        .link-line-interactive {
            fill: none;
            stroke-width: 2.5;
            stroke-dasharray: 6 4;
            transition: stroke 0.5s ease, stroke-width 0.3s ease;
        }
        .link-active-interactive {
            stroke: #00f2fe;
            animation: dash-move-int 20s linear infinite;
        }
        .link-inactive-interactive {
            stroke: #ef4444 !important;
            stroke-dasharray: none;
            animation: none;
        }
        .link-reparing-interactive {
            stroke: #eab308 !important;
            animation: dash-move-int 5s linear infinite;
        }
        @keyframes dash-move-int {
            to {
                stroke-dashoffset: -1000;
            }
        }
        .pulse-particle-interactive {
            fill: #00f2fe;
            filter: drop-shadow(0 0 4px #00f2fe);
        }
        .engineer-card {
            background: rgba(17, 24, 39, 0.6);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 16px;
            padding: 20px;
            display: flex;
            flex-direction: column;
            gap: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.25);
            align-self: start !important;
            height: auto !important;
        }
        .eng-console {
            display: flex;
            flex-direction: column;
            gap: 12px;
            background: rgba(15, 23, 42, 0.8);
            border: 1px solid rgba(168, 85, 247, 0.2);
            border-radius: 12px;
            padding: 15px;
            position: relative;
        }
        .eng-avatar-container {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .eng-avatar {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, #8b5cf6, #3b82f6);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: #fff;
            border: 2px solid #a855f7;
            box-shadow: 0 0 10px rgba(168, 85, 247, 0.4);
            position: relative;
        }
        .eng-status-glow {
            position: absolute;
            bottom: 0;
            right: 0;
            width: 12px;
            height: 12px;
            background-color: #10b981;
            border: 2px solid #0f172a;
            border-radius: 50%;
        }
        .eng-details h4 {
            font-size: 14px;
            font-weight: 600;
            margin: 0;
            color: white;
        }
        .eng-details p {
            font-size: 11px;
            color: #a855f7;
            margin: 2px 0 0 0;
            font-weight: 500;
        }
        .eng-bubble {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            padding: 10px;
            font-size: 12px;
            line-height: 1.4;
            color: #d1d5db;
            font-style: italic;
            border-left: 3px solid #a855f7;
        }
        .terminal-log-screen {
            background-color: #030712;
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            height: 180px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            padding: 12px;
            overflow-y: auto;
            color: #38bdf8;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .term-entry {
            line-height: 1.3;
        }
        .term-time {
            color: #6b7280;
        }
        .term-info { color: #38bdf8; }
        .term-warn { color: #f59e0b; }
        .term-error { color: #ef4444; }
        .term-success { color: #10b981; }
        .btn-sim-fail {
            background: linear-gradient(135deg, #a855f7, #6366f1);
            border: none;
            color: white;
            padding: 10px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-sim-fail:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(168, 85, 247, 0.3);
        }

        /* FAQ Open State */
        .faq-answer {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.4s ease-in-out;
            color: var(--text-muted);
        }

        .faq-item.faq-open .faq-question i {
            transform: rotate(180deg);
            color: var(--primary);
        }

        .faq-item.faq-open {
            border-color: var(--primary);
        }

        /* Slideshow Bullets Styling */
        .slider-bullets .bullet.active {
            background: var(--primary) !important;
            width: 24px !important;
            border-radius: 100px !important;
        }

        /* How It Works Steps Styling */
        .steps-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 32px;
            margin-top: 60px;
            justify-content: center;
        }

        .step-card {
            border-radius: 28px;
            padding: 48px 40px;
            text-align: left;
            position: relative;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            border: 1px solid rgba(255, 255, 255, 0.05);
            background: rgba(15, 23, 42, 0.3);
            display: flex;
            flex-direction: column;
            align-items: flex-start;
        }

        .step-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 0% 0%, var(--step-accent-glow) 0%, transparent 70%);
            opacity: 0;
            transition: opacity 0.4s ease;
            z-index: 1;
        }

        .step-card:hover::before {
            opacity: 1;
        }

        .step-card::after {
            content: '';
            position: absolute;
            bottom: -20px;
            right: -20px;
            width: 120px;
            height: 120px;
            background: var(--step-accent);
            filter: blur(80px);
            opacity: 0;
            transition: opacity 0.4s ease;
            pointer-events: none;
            z-index: -1;
        }

        .step-card:hover::after {
            opacity: 0.5;
        }

        .step-badge {
            position: absolute;
            top: 24px;
            right: 32px;
            font-family: 'Outfit', sans-serif;
            font-size: 56px;
            font-weight: 900;
            opacity: 0.05;
            color: var(--step-accent);
            transition: all 0.4s ease;
            line-height: 1;
        }

        .step-card:hover .step-badge {
            opacity: 0.25;
            transform: translateY(-4px) scale(1.1);
            text-shadow: 0 0 20px var(--step-accent);
        }

        .step-icon {
            width: 80px;
            height: 80px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            color: var(--step-accent);
            border-radius: 24px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin-bottom: 32px;
            position: relative;
            z-index: 2;
            transition: all 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: 0 8px 16px rgba(0,0,0,0.2);
        }

        .step-card:hover .step-icon {
            background: var(--step-accent);
            color: white;
            border-color: var(--step-accent);
            transform: rotate(8deg) scale(1.1);
            box-shadow: 0 10px 25px var(--step-accent-glow);
        }

        .step-card h3 {
            font-family: 'Outfit', sans-serif;
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 16px;
            color: white;
            letter-spacing: -0.5px;
            transition: color 0.3s ease;
        }

        .step-card:hover h3 {
            color: var(--step-accent);
        }

        .step-card p {
            color: var(--text-muted);
            font-size: 15px;
            line-height: 1.7;
            transition: color 0.3s ease;
        }

        .step-card:hover p {
            color: #e2e8f0;
        }

        /* eCommerce Grid Styles for Home Services Section */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 40px;
        }

        .product-card {
            background: rgba(30, 41, 59, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 20px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .product-card:hover {
            transform: translateY(-8px);
            border-color: rgba(255, 255, 255, 0.15);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
        }

        .product-card.selected {
            border-color: var(--primary) !important;
            box-shadow: 0 0 25px var(--primary-glow) !important;
        }

        .product-image-area {
            height: 180px;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            background: linear-gradient(135deg, rgba(30, 41, 59, 0.8) 0%, rgba(15, 23, 42, 0.9) 100%);
            border-bottom: 1px solid rgba(255, 255, 255, 0.04);
        }

        .product-image-area > i.main-icon {
            font-size: 64px;
            color: var(--primary);
            filter: drop-shadow(0 0 15px var(--primary-glow));
            transition: transform 0.4s ease;
        }

        .product-card:hover .product-image-area > i.main-icon {
            transform: scale(1.1) rotate(5deg);
        }

        .product-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.1);
            color: #cbd5e1;
            padding: 4px 12px;
            border-radius: 50px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .product-info {
            padding: 20px;
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .product-category {
            font-size: 11px;
            font-weight: 700;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .product-title {
            font-size: 18px;
            font-weight: 800;
            color: white;
            margin-bottom: 10px;
            line-height: 1.3;
            font-family: 'Outfit', sans-serif;
            text-align: left;
        }

        .product-description {
            font-size: 13.5px;
            color: #94a3b8;
            line-height: 1.5;
            margin-bottom: 20px;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            height: 60px;
            text-align: left;
        }

        .product-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid rgba(255, 255, 255, 0.05);
            padding-top: 15px;
            margin-top: auto;
        }

        .product-price-box {
            display: flex;
            flex-direction: column;
            text-align: left;
        }

        .product-price-label {
            font-size: 10px;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 600;
        }

        .product-price {
            font-size: 20px;
            font-weight: 800;
            color: #ff8a65;
        }

        .product-action-btn {
            background: var(--primary);
            border: none;
            color: white;
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }

        .product-action-btn:hover {
            opacity: 0.9;
        }

        /* Shopping Cart Drawer CSS */
        .cart-drawer {
            position: fixed;
            top: 0;
            right: -400px;
            width: 400px;
            height: 100%;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-left: 1px solid rgba(255, 255, 255, 0.08);
            box-shadow: -10px 0 30px rgba(0, 0, 0, 0.5);
            z-index: 9999;
            transition: right 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            display: flex;
            flex-direction: column;
        }

        .cart-drawer.open {
            right: 0;
        }

        .cart-header {
            padding: 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .cart-header h3 {
            margin: 0;
            font-family: 'Outfit', sans-serif;
            font-size: 20px;
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .cart-header .close-btn {
            background: none;
            border: none;
            color: #94a3b8;
            font-size: 28px;
            cursor: pointer;
            transition: color 0.2s;
            line-height: 1;
        }

        .cart-header .close-btn:hover {
            color: white;
        }

        .cart-body {
            flex: 1;
            overflow-y: auto;
            padding: 24px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .cart-footer {
            padding: 24px;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            background: rgba(10, 15, 30, 0.5);
        }

        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.05);
            padding: 12px 16px;
            border-radius: 12px;
            gap: 12px;
        }

        .cart-item-title {
            font-size: 13px;
            font-weight: 600;
            color: white;
            text-align: left;
        }

        .cart-item-price {
            font-size: 13px;
            font-weight: 700;
            color: #ff8a65;
        }

        .cart-remove-btn {
            background: none;
            border: none;
            color: #ef4444;
            cursor: pointer;
            font-size: 14px;
            opacity: 0.8;
            transition: 0.2s;
        }

        .cart-remove-btn:hover {
            opacity: 1;
            transform: scale(1.1);
        }

        .floating-cart-btn {
            position: fixed;
            bottom: 110px;
            right: 30px;
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary) 0%, #ff8a65 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 8px 24px rgba(99, 102, 241, 0.3);
            z-index: 1000;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .floating-cart-btn:hover {
            transform: scale(1.08);
        }

        .cart-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #ef4444;
            color: white;
            font-size: 11px;
            font-weight: 800;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid rgba(15, 23, 42, 0.95);
        }

        @media (max-width: 500px) {
            .cart-drawer {
                width: 100%;
                right: -100%;
            }
        }

        /* Hero Slider CSS */
        .hero-section {
            background: #060a12 !important;
            padding-top: 100px !important;
            position: relative;
            overflow: hidden;
            width: 100%;
        }

        .hero-canvas-el {
            position: absolute;
            user-select: none;
            pointer-events: auto;
            word-wrap: break-word;
            overflow-wrap: break-word;
            box-sizing: border-box;
        }

        #el-badge {
            background: rgba(99, 102, 241, 0.15) !important;
            border: 2px solid rgba(99, 102, 241, 0.3) !important;
            color: #3b82f6 !important;
            font-weight: 700 !important;
            border-radius: 20px !important;
            text-transform: uppercase !important;
            letter-spacing: 1px !important;
            white-space: nowrap !important;
            display: inline-block !important;
        }
        #el-title {
            color: #fff !important;
            font-weight: 800 !important;
            line-height: 1.2 !important;
            font-family: 'Outfit', sans-serif !important;
        }
        #el-subtitle {
            color: #94a3b8 !important;
            line-height: 1.5 !important;
        }
        #el-cta {
            border: none !important;
            background: transparent !important;
        }

        /* 16:9 aspect ratio wrapper - not needed, using aspect-ratio on wrapper */

        .hero-section .container {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            padding: 0 !important;
        }

        .hero-slider-container {
            position: relative;
            width: 100%;
            overflow: hidden;
        }

        .hero-slides-wrapper {
            display: flex;
            transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1);
            width: 100%;
            aspect-ratio: 16 / 9;
        }

        .hero-slide {
            min-width: 100%;
            width: 100%;
            height: 100%;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            box-sizing: border-box;
            border-radius: 0 !important;
            overflow: hidden;
            border: none !important;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            position: relative;
            container-type: inline-size;
        }

        .hero-slide > .hero-content {
            max-width: 700px;
            width: 100%;
            padding: 8% 8%;
            box-sizing: border-box;
            z-index: 2;
            position: relative;
        }

        .hero-slide h1 {
            font-size: clamp(28px, 3.5vw, 54px);
            font-weight: 800;
            line-height: 1.15;
            margin-bottom: 20px;
            text-transform: uppercase;
            letter-spacing: -0.5px;
            color: #ffffff;
            white-space: pre-wrap;
            background: none !important;
            -webkit-text-fill-color: initial !important;
        }

        .hero-slide p {
            font-size: 18px;
            color: #94a3b8;
            line-height: 1.6;
            margin-bottom: 35px;
        }

        /* Bordered Transparent CTA Button matching user visual */
        .btn-bordered-cta {
            border: 1px solid rgba(255, 255, 255, 0.3) !important;
            background: transparent !important;
            color: #ffffff !important;
            padding: 14px 32px;
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            border-radius: 0px; /* Rectangular as in screenshot */
            display: inline-block;
            text-decoration: none;
        }

        .btn-bordered-cta:hover {
            border-color: #ffffff !important;
            background: #ffffff !important;
            color: #000000 !important;
        }

        /* Nav Arrows Style matching screenshot (rect background with thin border) */
        .hero-slider-arrow {
            position: absolute;
            top: 40%;
            transform: translateY(-50%);
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.1);
            color: rgba(255,255,255,0.6);
            width: 46px;
            height: 46px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: 0.3s;
            z-index: 100;
            padding: 0;
        }

        .hero-slider-arrow:hover {
            background: rgba(255,255,255,0.1);
            border-color: rgba(255,255,255,0.3);
            color: #fff;
        }

        .hero-slider-arrow.prev {
            left: 0px;
        }

        .hero-slider-arrow.next {
            right: 0px;
        }

        /* Bottom Text Tabs Navigation */
        .hero-slider-nav-tabs {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 0;
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 10;
            background: rgba(6, 10, 18, 0.7);
            backdrop-filter: blur(10px);
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding: 12px 8%;
        }

        .hero-slider-nav-tabs .nav-tab {
            cursor: pointer;
            text-align: left;
            opacity: 0.4;
            transition: all 0.3s ease;
        }

        .hero-slider-nav-tabs .nav-tab:hover,
        .hero-slider-nav-tabs .nav-tab.active {
            opacity: 1;
        }

        .hero-slider-nav-tabs .nav-tab .tab-label {
            font-size: 11px;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 1px;
            display: block;
            margin-bottom: 4px;
            font-weight: 700;
        }

        .hero-slider-nav-tabs .nav-tab .tab-title {
            font-size: 13px;
            color: #ffffff;
            font-weight: 500;
            margin: 0;
            line-height: 1.4;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .hero-slider-progress-bar {
            position: absolute;
            bottom: 0px;
            left: 0;
            width: 100%;
            height: 2px;
            background: transparent;
            z-index: 10;
        }

        .hero-slider-progress-bar .progress-line {
            position: absolute;
            height: 2px;
            background: #ffffff;
            transition: all 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @media (max-width: 968px) {
            .hero-slide {
                flex-direction: column;
                text-align: left;
                gap: 30px;
            }
            .hero-slide > .hero-content {
                flex: none;
                width: 100%;
                text-align: center !important;
            }
            .hero-slide h1 {
                font-size: 36px;
            }
            .hero-slide p {
                font-size: 16px;
            }
            .hero-slider-nav-tabs {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 768px) {
            .hero-slide {
                aspect-ratio: 16/9 !important;
            }
            .hero-slide #el-title, 
            .hero-slide #el-subtitle {
                width: 85% !important;
            }
            .section-header h2 {
                font-size: 28px !important;
                line-height: 1.3 !important;
            }
        }
        @media (max-width: 480px) {
            .hero-slide {
                aspect-ratio: 16/9 !important;
            }
            .hero-slide #el-title, 
            .hero-slide #el-subtitle {
                width: 90% !important;
            }
            .section-header h2 {
                font-size: 22px !important;
                line-height: 1.3 !important;
            }
        }
    </style>
</head>

<body>

    <!-- Top Header Bar -->
    <div class="top-header">
        <div class="top-header-container">
            <div class="top-header-left">
                <?php if (!empty($settings['contact_phone'])): ?>
                    <a href="tel:<?= htmlspecialchars($settings['contact_phone']) ?>"><i class="fas fa-phone"></i> <?= htmlspecialchars($settings['contact_phone']) ?></a>
                <?php else: ?>
                    <a href="tel:+8801700000000"><i class="fas fa-phone"></i> +880 1700-000000</a>
                <?php endif; ?>
                
                <?php if (!empty($settings['contact_email'])): ?>
                    <a href="mailto:<?= htmlspecialchars($settings['contact_email']) ?>"><i class="fas fa-envelope"></i> <?= htmlspecialchars($settings['contact_email']) ?></a>
                <?php else: ?>
                    <a href="mailto:info@nur-lab.com"><i class="fas fa-envelope"></i> info@nur-lab.com</a>
                <?php endif; ?>
            </div>
            <div class="top-header-right">
                <a href="help.php"><i class="fas fa-question-circle"></i> Support & Tutorials</a>
                <span><i class="fas fa-circle" style="color: #10b981; font-size: 8px; animation: pulse 2s infinite;"></i> System Status: Online</span>
            </div>
        </div>
    </div>

    <!-- Sticky Navigation -->
    <nav class="navbar glass-panel">
        <div class="nav-container">
            <a href="<?= base_url() ?>" class="nav-logo">
                <img src="<?= base_url(htmlspecialchars($logo_url)) ?>?v=<?= $fav_ver ?>" alt="<?= htmlspecialchars($site_name) ?> - ISP Management Software Logo" class="logo-img"
                    onerror="this.src='<?= base_url('assets/img/logo.png') ?>'">
                <span><?php echo htmlspecialchars($site_name); ?></span>
            </a>

            <div class="nav-links">
                <a href="<?= base_url() ?>">Home</a>
                
                <!-- Features Dropdown -->
                <div class="nav-dropdown">
                    <a href="javascript:void(0)" class="dropdown-trigger">Features <i class="fas fa-chevron-down" style="font-size: 10px; margin-left: 2px; transition: transform 0.3s ease;"></i></a>
                    <div class="dropdown-menu glass-panel">
                        <a href="#network-flow"><i class="fas fa-network-wired"></i> Connectivity</a>
                        <a href="#features"><i class="fas fa-cubes"></i> Features</a>
                        <a href="#how-it-works"><i class="fas fa-tasks"></i> How It Works</a>
                    </div>
                </div>

                <a href="<?= base_url('services.php') ?>">Services</a>

                <a href="#pricing">Pricing</a>

                <?php if ($remote_vpn_status === 'on'): ?>
                    <a href="#vpn-section" style="color: #ff8a65; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;"><i class="fas fa-shield-alt" style="color: #ff8a65; font-size: 14px;"></i> Remote VPN</a>
                <?php endif; ?>

                <!-- Resources Dropdown -->
                <div class="nav-dropdown">
                    <a href="javascript:void(0)" class="dropdown-trigger">Resources <i class="fas fa-chevron-down" style="font-size: 10px; margin-left: 2px; transition: transform 0.3s ease;"></i></a>
                    <div class="dropdown-menu glass-panel">
                        <a href="#testimonials"><i class="fas fa-star"></i> Reviews</a>
                        <a href="#faq"><i class="fas fa-question-circle"></i> FAQ</a>
                        <a href="help.php"><i class="fas fa-book-open"></i> Tutorials</a>
                    </div>
                </div>

                <?php
                $sess = [];
                if (function_exists('session')) {
                    try {
                        $ci_session = session();
                        if ($ci_session) {
                            $ci_data = $ci_session->get();
                            if (is_array($ci_data) && !empty($ci_data)) {
                                $sess = $ci_data;
                            }
                        }
                    } catch (\Throwable $e) {}
                }
                if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
                    @session_start();
                }
                if (!empty($_SESSION) && is_array($_SESSION)) {
                    $sess = array_merge($_SESSION, $sess);
                }

                $is_any_logged_in = !empty($sess['admin_logged_in'])
                                 || !empty($sess['user_logged_in'])
                                 || !empty($sess['company_id'])
                                 || !empty($sess['reseller_id'])
                                 || !empty($sess['customer_id'])
                                 || (!empty($sess['role']) && strtolower((string)$sess['role']) !== 'visitor')
                                 || !empty($sess['admin_id'])
                                 || !empty($sess['user_id']);

                $dashboard_target_url = function_exists('base_url') ? base_url('login') : 'login';
                $role = strtolower((string)($sess['role'] ?? $sess['admin_role'] ?? ''));

                if (!empty($sess['admin_logged_in']) || $role === 'superadmin' || !empty($sess['admin_id'])) {
                    $dashboard_target_url = function_exists('base_url') ? base_url('admin/dashboard') : 'admin/dashboard';
                } elseif ($role === 'reseller' || !empty($sess['reseller_id'])) {
                    $dashboard_target_url = function_exists('base_url') ? base_url('reseller/dashboard') : 'reseller/dashboard';
                } elseif ($role === 'customer' || !empty($sess['customer_id'])) {
                    $dashboard_target_url = function_exists('base_url') ? base_url('customer/dashboard') : 'customer/dashboard';
                } elseif (!empty($sess['user_logged_in']) || !empty($sess['company_id']) || in_array($role, ['company_admin', 'manager', 'staff'])) {
                    $dashboard_target_url = function_exists('base_url') ? base_url('company/dashboard') : 'company/dashboard';
                }
                ?>

                <div id="nav-auth-buttons">
                <?php if ($is_any_logged_in): ?>
                    <a href="<?= $dashboard_target_url ?>" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fas fa-chart-line"></i> Dashboard
                    </a>
                <?php else: ?>
                    <a href="<?= function_exists('base_url') ? base_url('login') : 'login' ?>" class="btn btn-secondary">Login</a>
                    <a href="<?= function_exists('base_url') ? base_url('register') : 'register' ?>" class="btn btn-primary">Get Started</a>
                <?php endif; ?>
                </div>

                <script>
                (function() {
                    const isPhpLoggedIn = <?= json_encode((bool)$is_any_logged_in) ?>;
                    if (isPhpLoggedIn) {
                        try { localStorage.setItem('is_user_logged_in', '1'); } catch(e){}
                    } else {
                        const hasSessionCookie = document.cookie.split(';').some(item => item.trim().startsWith('ci_session=') || item.trim().startsWith('PHPSESSID='));
                        const isClientLogged = localStorage.getItem('is_user_logged_in') === '1';
                        
                        if (isClientLogged && hasSessionCookie) {
                            if (dashUrl === 'login' || !dashUrl) {
                                dashUrl = '<?= function_exists("base_url") ? base_url("admin/dashboard") : "admin/dashboard" ?>';
                            }
                            if (container) {
                                container.innerHTML = `<a href="${dashUrl}" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px;"><i class="fas fa-chart-line"></i> Dashboard</a>`;
                            }
                        }
                    }
                })();
                </script>
            </div>

            <button class="mobile-toggle" aria-label="Toggle Menu">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>

    <!-- Hero Slider Section -->
    <section class="hero-section" id="home" style="padding: 0; position: relative; background: #060a12; overflow: hidden; width: 100%;">
        <?php if (empty($hero_slides)): ?>
            <!-- Fallback Slide if database has no entries -->
            <div class="hero-slide active" style="position: relative; width: 100%; aspect-ratio: 16/9; background: #090d16; overflow: hidden; display: block;">
                <img src="<?= base_url('assets/img/hero-banner.jpg') ?>" 
                     style="width: 100%; height: 100%; object-fit: cover; display: block;" 
                     onerror="this.style.display='none'"
                     draggable="false">
            </div>
        <?php else: ?>
            <div class="hero-slider-wrapper" style="position: relative; width: 100%;">
                <?php foreach ($hero_slides as $index => $slide): ?>
                    <div class="hero-slide <?= $index === 0 ? 'active' : '' ?>" data-slide-index="<?= $index ?>" style="position: <?= $index === 0 ? 'relative' : 'absolute' ?>; inset: 0; width: 100%; aspect-ratio: 16/9; background: #090d16; overflow: hidden; display: <?= $index === 0 ? 'block' : 'none' ?>;">
                         <?php if (!empty($slide['image_path'])): ?>
                            <img src="<?= base_url(htmlspecialchars($slide['image_path'])) ?>" 
                                 style="width: 100%; height: 100%; object-fit: cover; display: block;" 
                                 draggable="false"
                                 <?= $index === 0 ? 'fetchpriority="high" loading="eager"' : 'loading="lazy"' ?>
                                 decoding="async">
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                
                <?php if (count($hero_slides) > 1): ?>
                    <!-- Arrow Controls -->
                    <button class="slider-arrow prev-arrow" onclick="changeSlide(-1)" style="position: absolute; left: 20px; top: 50%; transform: translateY(-50%); background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); color: #fff; width: 44px; height: 44px; border-radius: 50%; cursor: pointer; z-index: 10; display: flex; align-items: center; justify-content: center; transition: all 0.2s;"><i class="fas fa-chevron-left"></i></button>
                    <button class="slider-arrow next-arrow" onclick="changeSlide(1)" style="position: absolute; right: 20px; top: 50%; transform: translateY(-50%); background: rgba(0,0,0,0.5); border: 1px solid rgba(255,255,255,0.1); color: #fff; width: 44px; height: 44px; border-radius: 50%; cursor: pointer; z-index: 10; display: flex; align-items: center; justify-content: center; transition: all 0.2s;"><i class="fas fa-chevron-right"></i></button>
                    
                    <script>
                        let currentSlideIndex = 0;
                        const slides = document.querySelectorAll('.hero-slide');
                        function changeSlide(direction) {
                            slides[currentSlideIndex].classList.remove('active');
                            slides[currentSlideIndex].style.display = 'none';
                            slides[currentSlideIndex].style.position = 'absolute';
                            
                            currentSlideIndex = (currentSlideIndex + direction + slides.length) % slides.length;
                            
                            slides[currentSlideIndex].classList.add('active');
                            slides[currentSlideIndex].style.display = 'block';
                            slides[currentSlideIndex].style.position = 'relative';
                        }
                        // Auto-play slides every 6 seconds
                        setInterval(() => { changeSlide(1); }, 6000);
                    </script>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Network Flow Section -->
    <section class="network-flow-section" id="network-flow">
        <div class="container">
            <div class="section-header reveal" style="text-align: center; margin-bottom: 40px;">
                <span class="tagline">ইন্টারেক্টিভ নেটওয়ার্ক মনিটরিং</span>
                <h2><span style="display: inline-block;">লাইভ ট্রাফিক ও প্রকৌশলী</span> <span style="display: inline-block;">সাপোর্ট সিমুলেশন</span> <a href="#network-flow" class="section-anchor">#</a></h2>
                <p>নিচের যেকোনো নোড (যেমন Starlink বা OLT) এ ক্লিক করে সংযোগ বিচ্ছিন্ন করুন এবং দেখুন কিভাবে ইঞ্জিনিয়ার রিয়েল-টাইমে তা মেরামত করেন!</p>
            </div>

            <div class="network-interactive-grid">
                <div class="topo-svg-container">
                    <svg class="topo-svg-element" viewBox="0 0 1000 450" fill="none" xmlns="http://www.w3.org/2000/svg" style="width:100%; height:auto;">
                        <!-- Connection Lines -->
                        <!-- 1. API Connection -->
                        <path id="link-int-server" d="M 500 75 C 500 130, 330 130, 330 195" class="link-line-interactive link-active-interactive" stroke="#a855f7" />
                        <circle r="4" fill="#a855f7" class="pulse-particle-interactive">
                            <animateMotion dur="2.5s" repeatCount="indefinite" path="M 500 75 C 500 130, 330 130, 330 195" id="anim-int-server" />
                        </circle>

                        <!-- 2. Upstream Links -->
                        <path id="link-int-starlink" d="M 190 130 L 255 225" class="link-line-interactive link-active-interactive" />
                        <path id="link-int-otherisp" d="M 190 225 L 255 225" class="link-line-interactive link-active-interactive" />
                        <path id="link-int-sim" d="M 190 320 L 255 225" class="link-line-interactive link-active-interactive" />

                        <circle r="4" class="pulse-particle-interactive"><animateMotion dur="2s" repeatCount="indefinite" path="M 190 130 L 255 225" id="anim-int-starlink" /></circle>
                        <circle r="4" class="pulse-particle-interactive"><animateMotion dur="2.2s" repeatCount="indefinite" path="M 190 225 L 255 225" id="anim-int-otherisp" /></circle>
                        <circle r="4" class="pulse-particle-interactive"><animateMotion dur="2.4s" repeatCount="indefinite" path="M 190 320 L 255 225" id="anim-int-sim" /></circle>

                        <!-- 3. MikroTik to OLTs -->
                        <path id="link-int-gpon" d="M 405 225 L 470 150" class="link-line-interactive link-active-interactive" />
                        <path id="link-int-epon" d="M 405 225 L 470 300" class="link-line-interactive link-active-interactive" />

                        <circle r="4.5" class="pulse-particle-interactive"><animateMotion dur="2s" repeatCount="indefinite" path="M 405 225 L 470 150" id="anim-int-gpon" /></circle>
                        <circle r="4.5" class="pulse-particle-interactive"><animateMotion dur="2s" repeatCount="indefinite" path="M 405 225 L 470 300" id="anim-int-epon" /></circle>

                        <!-- 4. OLTs to Users -->
                        <path id="link-int-client1" d="M 620 150 L 780 47.5" class="link-line-interactive link-active-interactive" />
                        <path id="link-int-client2" d="M 620 150 L 780 104.5" class="link-line-interactive link-active-interactive" />
                        <path id="link-int-client3" d="M 620 150 L 780 161.5" class="link-line-interactive link-active-interactive" />
                        <path id="link-int-client4" d="M 620 150 L 780 218.5" class="link-line-interactive link-active-interactive" />

                        <path id="link-int-client5" d="M 620 300 L 780 275.5" class="link-line-interactive link-active-interactive" />
                        <path id="link-int-client6" d="M 620 300 L 780 332.5" class="link-line-interactive link-active-interactive" />
                        <path id="link-int-client7" d="M 620 300 L 780 389.5" class="link-line-interactive link-active-interactive" />

                        <circle r="3.5" class="pulse-particle-interactive"><animateMotion dur="2.4s" repeatCount="indefinite" path="M 620 150 L 780 47.5" id="anim-int-client1" /></circle>
                        <circle r="3.5" class="pulse-particle-interactive"><animateMotion dur="2.4s" repeatCount="indefinite" path="M 620 150 L 780 104.5" id="anim-int-client2" /></circle>
                        <circle r="3.5" class="pulse-particle-interactive"><animateMotion dur="2.4s" repeatCount="indefinite" path="M 620 150 L 780 161.5" id="anim-int-client3" /></circle>
                        <circle r="3.5" class="pulse-particle-interactive"><animateMotion dur="2.4s" repeatCount="indefinite" path="M 620 150 L 780 218.5" id="anim-int-client4" /></circle>

                        <circle r="3.5" class="pulse-particle-interactive"><animateMotion dur="2.4s" repeatCount="indefinite" path="M 620 300 L 780 275.5" id="anim-int-client5" /></circle>
                        <circle r="3.5" class="pulse-particle-interactive"><animateMotion dur="2.4s" repeatCount="indefinite" path="M 620 300 L 780 332.5" id="anim-int-client6" /></circle>
                        <circle r="3.5" class="pulse-particle-interactive"><animateMotion dur="2.4s" repeatCount="indefinite" path="M 620 300 L 780 389.5" id="anim-int-client7" /></circle>

                        <!-- Nodes -->
                        <!-- Billing Cloud -->
                        <foreignObject x="410" y="15" width="180" height="60">
                            <div class="topo-card topo-card-interactive" style="border-color: rgba(168, 85, 247, 0.4); box-shadow: 0 0 15px rgba(168, 85, 247, 0.25); justify-content: center; position: relative;" onclick="triggerIntEngineerAction('Server health audit')">
                                <span class="status-dot" id="dot-int-server" style="background-color: #c084fc; box-shadow: 0 0 8px #c084fc;"></span>
                                <div class="topo-card-icon" style="color: #c084fc; filter: drop-shadow(0 0 5px rgba(168, 85, 247, 0.4)); font-size: 16px;"><i class="fas fa-cloud"></i></div>
                                <div class="topo-card-content">
                                    <div class="topo-card-title" style="font-size: 11px;"><?= strtoupper($site_name) ?></div>
                                    <div class="topo-card-desc" style="font-size: 9px; margin-top: 1px;">API Port: 8728 (Secured)</div>
                                </div>
                            </div>
                        </foreignObject>

                        <!-- WANs -->
                        <foreignObject x="40" y="100" width="150" height="60">
                            <div class="topo-card topo-card-interactive" style="position: relative;" onclick="toggleIntLink('starlink')">
                                <span class="status-dot" id="dot-int-starlink" style="background-color: #10b981;"></span>
                                <div class="topo-card-icon" style="font-size: 15px;"><i class="fas fa-satellite-dish"></i></div>
                                <div class="topo-card-content">
                                    <div class="topo-card-title" style="font-size: 11px;">Starlink</div>
                                    <div class="topo-card-desc" style="font-size: 9px;">Primary WAN (220M)</div>
                                </div>
                            </div>
                        </foreignObject>

                        <foreignObject x="40" y="195" width="150" height="60">
                            <div class="topo-card topo-card-interactive" style="position: relative;" onclick="toggleIntLink('otherisp')">
                                <span class="status-dot" id="dot-int-otherisp" style="background-color: #10b981;"></span>
                                <div class="topo-card-icon" style="font-size: 15px;"><i class="fas fa-network-wired"></i></div>
                                <div class="topo-card-content">
                                    <div class="topo-card-title" style="font-size: 11px;">Other ISP</div>
                                    <div class="topo-card-desc" style="font-size: 9px;">Secondary WAN (1G)</div>
                                </div>
                            </div>
                        </foreignObject>

                        <foreignObject x="40" y="290" width="150" height="60">
                            <div class="topo-card topo-card-interactive" style="position: relative;" onclick="toggleIntLink('sim')">
                                <span class="status-dot" id="dot-int-sim" style="background-color: #10b981;"></span>
                                <div class="topo-card-icon" style="font-size: 15px;"><i class="fas fa-signal"></i></div>
                                <div class="topo-card-content">
                                    <div class="topo-card-title" style="font-size: 11px;">SIM Router</div>
                                    <div class="topo-card-desc" style="font-size: 9px;">Backup WAN (50M)</div>
                                </div>
                            </div>
                        </foreignObject>

                        <!-- MikroTik -->
                        <foreignObject x="255" y="195" width="150" height="60">
                            <div class="topo-card topo-card-interactive" style="position: relative;" onclick="triggerIntEngineerAction('MikroTik interface check')">
                                <span class="status-dot" id="dot-int-mikrotik" style="background-color: #10b981;"></span>
                                <div class="topo-card-icon" style="font-size: 15px;"><i class="fas fa-route"></i></div>
                                <div class="topo-card-content">
                                    <div class="topo-card-title" style="font-size: 11px;">MikroTik</div>
                                    <div class="topo-card-desc" style="font-size: 9px;">Core Router (10G SFP+)</div>
                                </div>
                            </div>
                        </foreignObject>

                        <!-- OLTs -->
                        <foreignObject x="470" y="120" width="150" height="60">
                            <div class="topo-card topo-card-interactive" style="position: relative;" onclick="toggleIntLink('gpon')">
                                <span class="status-dot" id="dot-int-gpon" style="background-color: #10b981;"></span>
                                <div class="topo-card-icon" style="font-size: 15px;"><i class="fas fa-server"></i></div>
                                <div class="topo-card-content">
                                    <div class="topo-card-title" style="font-size: 11px;">GPON OLT</div>
                                    <div class="topo-card-desc" style="font-size: 9px;">1:64 Split (Port 1-8)</div>
                                </div>
                            </div>
                        </foreignObject>

                        <foreignObject x="470" y="270" width="150" height="60">
                            <div class="topo-card topo-card-interactive" style="position: relative;" onclick="toggleIntLink('epon')">
                                <span class="status-dot" id="dot-int-epon" style="background-color: #10b981;"></span>
                                <div class="topo-card-icon" style="font-size: 15px;"><i class="fas fa-server"></i></div>
                                <div class="topo-card-content">
                                    <div class="topo-card-title" style="font-size: 11px;">EPON OLT</div>
                                    <div class="topo-card-desc" style="font-size: 9px;">1:32 Split (Port 1-4)</div>
                                </div>
                            </div>
                        </foreignObject>

                        <!-- Clients -->
                        <foreignObject x="780" y="25" width="170" height="45">
                            <div class="topo-card mini topo-card-interactive" style="position: relative;" onclick="toggleIntLink('client1')">
                                <span class="status-dot" id="dot-int-client1" style="width: 5px; height: 5px; background-color: #10b981;"></span>
                                <div class="topo-card-icon"><i class="fas fa-home"></i></div>
                                <div class="topo-card-content">
                                    <div class="topo-card-title">গ্রাহক ১ (GPON)</div>
                                    <div class="topo-card-desc">Active (20 Mbps)</div>
                                </div>
                            </div>
                        </foreignObject>

                        <foreignObject x="780" y="82" width="170" height="45">
                            <div class="topo-card mini topo-card-interactive" style="position: relative;" onclick="toggleIntLink('client2')">
                                <span class="status-dot" id="dot-int-client2" style="width: 5px; height: 5px; background-color: #10b981;"></span>
                                <div class="topo-card-icon"><i class="fas fa-home"></i></div>
                                <div class="topo-card-content">
                                    <div class="topo-card-title">গ্রাহক ২ (GPON)</div>
                                    <div class="topo-card-desc">Active (30 Mbps)</div>
                                </div>
                            </div>
                        </foreignObject>

                        <foreignObject x="780" y="139" width="170" height="45">
                            <div class="topo-card mini topo-card-interactive" style="position: relative;" onclick="toggleIntLink('client3')">
                                <span class="status-dot" id="dot-int-client3" style="width: 5px; height: 5px; background-color: #10b981;"></span>
                                <div class="topo-card-icon"><i class="fas fa-home"></i></div>
                                <div class="topo-card-content">
                                    <div class="topo-card-title">গ্রাহক ৩ (GPON)</div>
                                    <div class="topo-card-desc">Active (10 Mbps)</div>
                                </div>
                            </div>
                        </foreignObject>

                        <foreignObject x="780" y="196" width="170" height="45">
                            <div class="topo-card mini topo-card-interactive" style="position: relative;" onclick="toggleIntLink('client4')">
                                <span class="status-dot" id="dot-int-client4" style="width: 5px; height: 5px; background-color: #10b981;"></span>
                                <div class="topo-card-icon"><i class="fas fa-home"></i></div>
                                <div class="topo-card-content">
                                    <div class="topo-card-title">গ্রাহক ৪ (GPON)</div>
                                    <div class="topo-card-desc">Active (50 Mbps)</div>
                                </div>
                            </div>
                        </foreignObject>

                        <foreignObject x="780" y="253" width="170" height="45">
                            <div class="topo-card mini topo-card-interactive" style="position: relative;" onclick="toggleIntLink('client5')">
                                <span class="status-dot" id="dot-int-client5" style="width: 5px; height: 5px; background-color: #10b981;"></span>
                                <div class="topo-card-icon"><i class="fas fa-home"></i></div>
                                <div class="topo-card-content">
                                    <div class="topo-card-title">গ্রাহক ৫ (EPON)</div>
                                    <div class="topo-card-desc">Active (15 Mbps)</div>
                                </div>
                            </div>
                        </foreignObject>

                        <foreignObject x="780" y="310" width="170" height="45">
                            <div class="topo-card mini topo-card-interactive" style="position: relative;" onclick="toggleIntLink('client6')">
                                <span class="status-dot" id="dot-int-client6" style="width: 5px; height: 5px; background-color: #10b981;"></span>
                                <div class="topo-card-icon"><i class="fas fa-home"></i></div>
                                <div class="topo-card-content">
                                    <div class="topo-card-title">গ্রাহক ৬ (EPON)</div>
                                    <div class="topo-card-desc">Active (25 Mbps)</div>
                                </div>
                            </div>
                        </foreignObject>

                        <foreignObject x="780" y="367" width="170" height="45">
                            <div class="topo-card mini topo-card-interactive" style="position: relative;" onclick="toggleIntLink('client7')">
                                <span class="status-dot" id="dot-int-client7" style="width: 5px; height: 5px; background-color: #10b981;"></span>
                                <div class="topo-card-icon"><i class="fas fa-home"></i></div>
                                <div class="topo-card-content">
                                    <div class="topo-card-title">গ্রাহক ৭ (EPON)</div>
                                    <div class="topo-card-desc">Active (40 Mbps)</div>
                                </div>
                            </div>
                        </foreignObject>
                    </svg>
                </div>

                <!-- Engineer Control Console Sidebar -->
                <div class="engineer-card">
                    <div class="eng-console">
                        <div class="eng-avatar-container">
                            <div class="eng-avatar" id="homeEngAvatar">👨‍💻</div>
                            <div class="eng-details">
                                <h4>AL AN NUR</h4>
                                <p id="homeEngStatus">Status: Active Support</p>
                            </div>
                            <div class="eng-status-glow" id="homeEngGlow" style="background-color: #10b981;"></div>
                        </div>
                        <div class="eng-bubble" id="homeEngBubble">
                            "সিস্টেম পুরোপুরি সচল এবং স্থিতিশীল আছে। নেটওয়ার্ক মনিটর করছি।"
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <span style="font-size: 12px; font-weight: 600; color: #94a3b8; letter-spacing: 0.5px; display: block; margin-bottom: 2px;">DIAGNOSTICS LOGS</span>
                        <div class="terminal-log-screen" id="homeLogScreen">
                            <div class="term-entry"><span class="term-time">[07:58:00]</span> <span class="term-success">SYSTEM ONLINE: Diagnostics portal loaded.</span></div>
                            <div class="term-entry"><span class="term-time">[07:58:02]</span> <span class="term-info">API connection established to MikroTik router.</span></div>
                        </div>
                    </div>

                    <button class="btn-sim-fail" onclick="simulateHomeRandomFailure()">
                        <i class="fas fa-bolt"></i> Simulate Random Link Cut
                    </button>
                </div>
            </div>
        </div>

        <script>
            const homeLogs = document.getElementById('homeLogScreen');
            const homeEngStatus = document.getElementById('homeEngStatus');
            const homeEngGlow = document.getElementById('homeEngGlow');
            const homeEngBubble = document.getElementById('homeEngBubble');
            const homeEngAvatar = document.getElementById('homeEngAvatar');

            const homeState = {
                starlink: true,
                otherisp: true,
                sim: true,
                gpon: true,
                epon: true,
                client1: true,
                client2: true,
                client3: true,
                client4: true,
                client5: true,
                client6: true,
                client7: true,
                isRepairing: false
            };

            function addHomeLog(message, type = 'info') {
                const time = new Date().toLocaleTimeString();
                const logClass = `term-${type}`;
                const entry = document.createElement('div');
                entry.className = 'term-entry';
                entry.innerHTML = `<span class="term-time">[${time}]</span> <span class="${logClass}">${message}</span>`;
                homeLogs.appendChild(entry);
                homeLogs.scrollTop = homeLogs.scrollHeight;
            }

            function toggleIntLink(nodeId) {
                if (homeState.isRepairing) {
                    addHomeLog("Engineer is currently repairing a link. Please wait...", "warn");
                    return;
                }

                homeState[nodeId] = !homeState[nodeId];
                
                const link = document.getElementById(`link-int-${nodeId}`);
                const dot = document.getElementById(`dot-int-${nodeId}`);
                const anim = document.getElementById(`anim-int-${nodeId}`);

                if (!homeState[nodeId]) {
                    link.classList.remove('link-active-interactive');
                    link.classList.add('link-inactive-interactive');
                    if (dot) dot.style.backgroundColor = '#ef4444';
                    if (anim) anim.setAttribute('dur', '0s');
                    
                    addHomeLog(`ALERT: Link [${nodeId.toUpperCase()}] down! Connection lost.`, 'error');
                    homeEngineerAlert(nodeId);
                } else {
                    link.classList.remove('link-inactive-interactive');
                    link.classList.add('link-active-interactive');
                    if (dot) dot.style.backgroundColor = '#10b981';
                    if (anim) anim.setAttribute('dur', '2s');
                    addHomeLog(`RESTORED: Link [${nodeId.toUpperCase()}] is back online manually.`, 'success');
                }
            }

            function homeEngineerAlert(nodeId) {
                homeState.isRepairing = true;
                homeEngGlow.style.backgroundColor = "#ef4444";
                homeEngStatus.innerText = "Status: Troubleshooting...";
                homeEngAvatar.innerText = "😰";
                homeEngBubble.innerText = `🚨 "সতর্কবার্তা! [${nodeId.toUpperCase()}] লিংকটি বিচ্ছিন্ন হয়েছে। আমি অটো-ডায়াগনস্টিকস রান করছি..."`;

                setTimeout(() => {
                    addHomeLog(`Engineer diagnosing packet loss on ${nodeId.toUpperCase()}...`, 'warn');
                    homeEngStatus.innerText = "Status: Re-routing & Repairing...";
                    homeEngAvatar.innerText = "🔧";
                    homeEngBubble.innerText = `"মূল সমস্যা চিহ্নিত হয়েছে। ইন্টারফেস রিবুট করে ট্রাফিক রি-রুট করছি..."`;
                    
                    const link = document.getElementById(`link-int-${nodeId}`);
                    link.classList.remove('link-inactive-interactive');
                    link.classList.add('link-reparing-interactive');

                    setTimeout(() => {
                        homeState[nodeId] = true;
                        link.classList.remove('link-reparing-interactive');
                        link.classList.add('link-active-interactive');
                        
                        const dot = document.getElementById(`dot-int-${nodeId}`);
                        if (dot) dot.style.backgroundColor = '#10b981';
                        
                        const anim = document.getElementById(`anim-int-${nodeId}`);
                        if (anim) anim.setAttribute('dur', '2s');

                        addHomeLog(`RESOLVED: Link [${nodeId.toUpperCase()}] successfully repaired by AL AN NUR.`, 'success');
                        
                        homeEngGlow.style.backgroundColor = "#10b981";
                        homeEngStatus.innerText = "Status: Active Support";
                        homeEngAvatar.innerText = "😎";
                        homeEngBubble.innerText = `"সংযোগ সফলভাবে পুনঃস্থাপিত হয়েছে! লিংকটি এখন পুরোপুরি সচল।"`;
                        
                        homeState.isRepairing = false;
                    }, 4000);

                }, 2500);
            }

            function simulateHomeRandomFailure() {
                const infraKeys = ['starlink', 'otherisp', 'sim', 'gpon', 'epon'];
                const clientKeys = ['client1', 'client2', 'client3', 'client4', 'client5', 'client6', 'client7'];
                
                // 50% chance for core network failure, 50% chance for client failure
                const pickInfra = Math.random() < 0.5;
                let candidates = [];
                
                if (pickInfra) {
                    candidates = infraKeys.filter(k => homeState[k]);
                    if (candidates.length === 0) candidates = clientKeys.filter(k => homeState[k]);
                } else {
                    candidates = clientKeys.filter(k => homeState[k]);
                    if (candidates.length === 0) candidates = infraKeys.filter(k => homeState[k]);
                }
                
                if (candidates.length === 0) return;
                const randomKey = candidates[Math.floor(Math.random() * candidates.length)];
                toggleIntLink(randomKey);
            }

            function triggerIntEngineerAction(action) {
                if (homeState.isRepairing) return;
                addHomeLog(`Running manual check: ${action}...`, 'info');
                homeEngBubble.innerText = `"${action} চালানো হচ্ছে... সবকিছু স্বাভাবিক রয়েছে!"`;
                homeEngAvatar.innerText = "🧠";
                setTimeout(() => {
                    homeEngAvatar.innerText = "😎";
                }, 1500);
            }

            // Auto simulation loop: triggers a failure automatically every 15-20 seconds
            function startAutoSimulation() {
                setInterval(() => {
                    const isAllHealthy = ['starlink', 'otherisp', 'sim', 'gpon', 'epon', 'client1', 'client2', 'client3', 'client4', 'client5', 'client6', 'client7'].every(k => homeState[k]);
                    if (!homeState.isRepairing && isAllHealthy) {
                        // Add some randomness to trigger time
                        setTimeout(() => {
                            simulateHomeRandomFailure();
                        }, Math.random() * 4000);
                    }
                }, 16000);
            }
            startAutoSimulation();
        </script>
    </section>

    <!-- Features Section -->
    <section class="features-section" id="features">
        <div class="container">
            <div class="section-header reveal">
                <span class="tagline">শক্তিশালী কোর ফিচার</span>
                <h2>ব্যবসা বড় করার সব সমাধান <a href="#features" class="section-anchor">#</a></h2>
                <p>আধুনিক আইএসপি প্রদানকারীদের জন্য নেটওয়ার্ক বিশেষজ্ঞদের দ্বারা ডিজাইনকৃত।</p>
            </div>

            <div class="features-grid">
                <?php foreach ($db_features as $f): ?>
                    <div class="feature-card glass-panel reveal">
                        <div class="feature-icon"><i class="fas <?php echo htmlspecialchars($f['icon']); ?>"></i></div>
                        <h3><?php echo htmlspecialchars($f['title']); ?></h3>
                        <p><?php echo htmlspecialchars($f['description'] ?? ($f['desc'] ?? '')); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    

    <!-- How It Works Section -->
    <section class="how-it-works" id="how-it-works">
        <div class="container">
            <div class="section-header reveal">
                <span class="tagline">শুরু করা যাক</span>
                <h2>যেভাবে কাজ করে <a href="#how-it-works" class="section-anchor">#</a></h2>
                <p>মাত্র ৩টি সহজ ধাপে আপনার আইএসপি নেটওয়ার্ক বিলিং এবং ইউজার ম্যানেজমেন্ট অটোমেট করুন।</p>
            </div>

            <div class="steps-grid">
                <div class="step-card glass-panel reveal">
                    <div class="step-badge">01</div>
                    <div class="step-icon"><i class="fas fa-building"></i></div>
                    <h3>কোম্পানি সেটআপ ও সাবস্ক্রিপশন</h3>
                    <p>আপনার আইএসপি কোম্পানির প্রোফাইল নিবন্ধন করুন এবং আপনার ইউজার ও রাউটার ক্যাপাসিটির ওপর ভিত্তি করে সাবস্ক্রিপশন প্ল্যান সক্রিয় করুন।</p>
                </div>
                
                <div class="step-card glass-panel reveal">
                    <div class="step-badge">02</div>
                    <div class="step-icon"><i class="fas fa-server"></i></div>
                    <h3>মাইক্রোটিক রাউটার কানেক্ট করুন</h3>
                    <p>আপনার প্যানেলের রাউটার ট্যাবে যান, আপনার মাইক্রোটিক API/SSH ক্রেডেন্সিয়াল লিখুন এবং আপনার আইপি পুল ও প্রোফাইল ম্যাপ করুন।</p>
                </div>
                
                <div class="step-card glass-panel reveal">
                    <div class="step-badge">03</div>
                    <div class="step-icon"><i class="fas fa-users-cog"></i></div>
                    <h3>কাস্টমার অ্যাড ও অটো-বিলিং</h3>
                    <p>PPPoE বা হটস্পট ক্লায়েন্ট ইম্পোর্ট করুন। সিস্টেমটি স্বয়ংক্রিয়ভাবে বিলিং নোটিফিকেশন, অটো-এক্সপায়ারি, রিনিউয়াল এবং অনলাইন পেমেন্ট গেটওয়ে পরিচালনা করবে।</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Pricing Section -->
    <section class="pricing-section" id="pricing">
        <div class="container">
            <div class="section-header reveal">
                <span class="tagline">Pricing Plans</span>
                <h2>Simple, transparent pricing <a href="#pricing" class="section-anchor">#</a></h2>

                <div class="pricing-toggle">
                    <span>Monthly</span>
                    <label class="switch">
                        <input type="checkbox" id="billing-toggle">
                        <span class="slider round"></span>
                    </label>
                    <span>Yearly <span class="save-tag">Save 20%</span></span>
                </div>
            </div>

            <div class="pricing-grid">
                <?php foreach ($packages as $pkg):
                    $is_best = ($pkg['price'] >= 1000 && $pkg['price'] <= 3000);
                    ?>
                    <div class="pricing-card glass-panel <?php echo $is_best ? 'popular' : ''; ?> reveal">
                        <?php if ($is_best): ?>
                            <div class="popular-badge">Most Popular</div>
                        <?php endif; ?>
                        <h3><?php echo htmlspecialchars($pkg['name']); ?></h3>
                        <?php if (!empty($pkg['description'])): ?>
                            <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 20px; line-height: 1.5;"><?php echo htmlspecialchars($pkg['description']); ?></p>
                        <?php endif; ?>
                        <div class="price-container">
                            <span class="currency">৳</span>
                            <span class="amount" data-monthly="<?php echo $pkg['price']; ?>"
                                data-yearly="<?php echo $pkg['yearly_price'] > 0 ? $pkg['yearly_price'] : ($pkg['price'] * 10); ?>">
                                <?php echo number_format($pkg['price'], 0); ?>
                            </span>
                            <span class="period"
                                data-monthly="/<?php echo ($pkg['duration_unit'] == 'day' ? 'day' : ($pkg['duration_unit'] == 'year' ? 'yr' : 'mo')); ?>"
                                data-yearly="/yr">/<?php echo ($pkg['duration_unit'] == 'day' ? 'day' : ($pkg['duration_unit'] == 'year' ? 'yr' : 'mo')); ?></span>
                        </div>
                        <ul class="plan-features">
                            <li><i class="fas fa-network-wired"></i> PPPoE Users:
                                <?php echo ($pkg['max_pppoe_users'] > 0 ? $pkg['max_pppoe_users'] : 'Unlimited'); ?>
                            </li>
                            <li><i class="fas fa-wifi"></i> Hotspot Users:
                                <?php echo ($pkg['max_hotspot_users'] > 0 ? $pkg['max_hotspot_users'] : 'Unlimited'); ?>
                            </li>
                            <li><i class="fas fa-user-tie"></i> Resellers:
                                <?php echo ($pkg['max_resellers'] > 0 ? $pkg['max_resellers'] : 'Unlimited'); ?>
                            </li>
                            <li><i class="fas fa-microchip"></i> Routers:
                                <?php echo ($pkg['max_routers'] > 0 ? $pkg['max_routers'] : 'Unlimited'); ?>
                            </li>
                            <li><i class="fas fa-calendar-alt"></i> Duration:
                                <span class="duration-text"
                                    data-monthly="<?php echo formatDuration($pkg['duration_value'], $pkg['duration_unit'], $pkg['duration_days']); ?>"
                                    data-yearly="1 Year">
                                    <?php echo formatDuration($pkg['duration_value'], $pkg['duration_unit'], $pkg['duration_days']); ?>
                                </span>
                            </li>
                            <?php if (!empty($pkg['setup_fee']) && $pkg['setup_fee'] > 0): ?>
                                <li><i class="fas fa-coins"></i> Setup Fee:
                                    ৳<?php echo number_format($pkg['setup_fee']); ?> <span style="font-size: 11px; opacity: 0.8;">(Optional)</span>
                                </li>
                            <?php endif; ?>
                            <li><i class="fas fa-check-circle"></i> Full MikroTik API Support</li>
                            <?php if (isset($package_features[$pkg['id']])): ?>
                                <?php foreach ($package_features[$pkg['id']] as $feat): ?>
                                    <?php if ($feat['status'] === 'hide') continue; ?>
                                    <li>
                                        <?php if ($feat['status'] === 'tick'): ?>
                                            <i class="fas fa-check-circle" style="color: #10b981;"></i>
                                        <?php else: ?>
                                            <i class="fas fa-times-circle" style="color: #ef4444;"></i>
                                        <?php endif; ?>
                                        <?= htmlspecialchars($feat['name']) ?>
                                    </li>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </ul>
                        <a href="register.php?package_id=<?php echo $pkg['id']; ?>" class="btn btn-primary btn-block">Get
                            Started</a>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Remote VPN Features & Pricing Section -->
    <?php if ($remote_vpn_status === 'on'): ?>
        <section class="vpn-section" id="vpn-section" style="padding: 120px 0; background: radial-gradient(circle at 50% 0%, rgba(255, 138, 101, 0.05) 0%, transparent 60%);">
            <div class="container">
                <div class="section-header reveal">
                    <span class="tagline" style="color: #ff8a65;">🛡️ Premium Connectivity</span>
                    <h2>Premium Remote VPN Services <a href="#vpn-section" class="section-anchor">#</a></h2>
                    <p>The most reliable VPN service to securely access and manage your MikroTik routers remotely from anywhere without public IP limitations.</p>
                </div>

                <!-- VPN Features Grid -->
                <div class="features-grid" style="margin-bottom: 80px;">
                    <div class="feature-card glass-panel reveal" style="border-radius: 24px; padding: 40px; transition: var(--transition);">
                        <div class="feature-icon" style="background: rgba(255, 138, 101, 0.1); color: #ff8a65; width: 60px; height: 60px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 20px;"><i class="fas fa-lock"></i></div>
                        <h3 style="font-size: 20px; font-weight: 700; color: white; margin-bottom: 12px;">256-bit AES Encryption</h3>
                        <p style="color: var(--text-muted); font-size: 14.5px; line-height: 1.6;">Military-grade 256-bit AES encryption is used to keep all your network communications and credentials completely secure.</p>
                    </div>

                    <div class="feature-card glass-panel reveal" style="border-radius: 24px; padding: 40px; transition: var(--transition);">
                        <div class="feature-icon" style="background: rgba(255, 138, 101, 0.1); color: #ff8a65; width: 60px; height: 60px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 20px;"><i class="fas fa-bolt"></i></div>
                        <h3 style="font-size: 20px; font-weight: 700; color: white; margin-bottom: 12px;">Zero-Lag API Sync</h3>
                        <p style="color: var(--text-muted); font-size: 14.5px; line-height: 1.6;">Experience zero lag on remote MikroTik router connections. Sync users, logs, and active queues in a fraction of a second.</p>
                    </div>

                    <div class="feature-card glass-panel reveal" style="border-radius: 24px; padding: 40px; transition: var(--transition);">
                        <div class="feature-icon" style="background: rgba(255, 138, 101, 0.1); color: #ff8a65; width: 60px; height: 60px; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 20px;"><i class="fas fa-server"></i></div>
                        <h3 style="font-size: 20px; font-weight: 700; color: white; margin-bottom: 12px;">Multi-Node Redundancy</h3>
                        <p style="color: var(--text-muted); font-size: 14.5px; line-height: 1.6;">Equipped with multiple cloud backup nodes. If one goes offline, traffic automatically shifts to another node instantly guaranteeing 99.9% uptime.</p>
                    </div>
                </div>

                <!-- VPN Showcase Layout -->
                <style>
                @keyframes signalMove {
                    0% { left: 0%; }
                    100% { left: 100%; }
                }
                @keyframes signalMoveReverse {
                    0% { left: 100%; }
                    100% { left: 0%; }
                }
                @keyframes blink {
                    0%, 100% { opacity: 0.4; }
                    50% { opacity: 1; }
                }
                </style>

                <div class="vpn-showcase-container" style="display: grid; grid-template-columns: 1.2fr 1fr; gap: 48px; align-items: center; margin-top: 40px;">
                    <!-- Left: Real technical benefits and features list -->
                    <div class="vpn-benefits-details" style="text-align: left;">
                        <h3 style="font-family: 'Outfit', sans-serif; font-size: 28px; font-weight: 800; color: white; margin-bottom: 20px; text-align: left;">Connect your MikroTik router remotely without a Public IP!</h3>
                        <p style="color: var(--text-muted); font-size: 15.5px; line-height: 1.7; margin-bottom: 30px;">
                            Our remote VPN allows you to securely link your local MikroTik routers to the cloud billing panel using any standard broadband or mobile internet connection. No real or public IP required!
                        </p>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 35px;">
                            <div style="display: flex; gap: 12px; align-items: flex-start;">
                                <div style="color: #ff8a65; font-size: 20px; margin-top: 3px;"><i class="fas fa-check-circle"></i></div>
                                <div style="text-align: left;">
                                    <h4 style="font-size: 16px; font-weight: 700; color: white; margin-bottom: 6px;">No Public IP Required</h4>
                                    <p style="color: var(--text-muted); font-size: 13px; line-height: 1.4;">Works seamlessly on standard NATed or local dynamic IP connections.</p>
                                </div>
                            </div>
                            
                            <div style="display: flex; gap: 12px; align-items: flex-start;">
                                <div style="color: #ff8a65; font-size: 20px; margin-top: 3px;"><i class="fas fa-check-circle"></i></div>
                                <div style="text-align: left;">
                                    <h4 style="font-size: 16px; font-weight: 700; color: white; margin-bottom: 6px;">Dedicated Static Port</h4>
                                    <p style="color: var(--text-muted); font-size: 13px; line-height: 1.4;">Assigned a unique, secure, and permanent port for each router connectivity.</p>
                                </div>
                            </div>

                            <div style="display: flex; gap: 12px; align-items: flex-start;">
                                <div style="color: #ff8a65; font-size: 20px; margin-top: 3px;"><i class="fas fa-check-circle"></i></div>
                                <div style="text-align: left;">
                                    <h4 style="font-size: 16px; font-weight: 700; color: white; margin-bottom: 6px;">1-Click Auto Config</h4>
                                    <p style="color: var(--text-muted); font-size: 13px; line-height: 1.4;">Run a single simple command script inside your router terminal to connect instantly.</p>
                                </div>
                            </div>

                            <div style="display: flex; gap: 12px; align-items: flex-start;">
                                <div style="color: #ff8a65; font-size: 20px; margin-top: 3px;"><i class="fas fa-check-circle"></i></div>
                                <div style="text-align: left;">
                                    <h4 style="font-size: 16px; font-weight: 700; color: white; margin-bottom: 6px;">24/7 Live Monitoring</h4>
                                    <p style="color: var(--text-muted); font-size: 13px; line-height: 1.4;">Receive automated real-time alert notifications if your router disconnects.</p>
                                </div>
                            </div>
                        </div>

                        <a href="https://wa.me/8801700000000" target="_blank" class="btn btn-primary btn-lg" style="background: linear-gradient(135deg, #ff8a65 0%, #ff6b3d 100%); border: none; box-shadow: 0 10px 25px rgba(255,138,101,0.25); text-decoration: none;">
                            <i class="fas fa-comments" style="margin-right: 10px;"></i> Contact Us
                        </a>
                    </div>

                    <!-- Right: Glowing network diagram using pure responsive HTML & CSS -->
                    <div class="vpn-topology-visual glass-panel" style="padding: 40px; border-radius: 28px; text-align: center; border: 1px solid rgba(255,255,255,0.06); background: rgba(15, 23, 42, 0.3); position: relative; overflow: hidden; display: flex; flex-direction: column; justify-content: center; min-height: 380px;">
                        <div style="position: absolute; top: -50px; left: -50px; width: 150px; height: 150px; background: rgba(255, 138, 101, 0.08); filter: blur(50px); border-radius: 50%;"></div>
                        <div style="position: absolute; bottom: -50px; right: -50px; width: 150px; height: 150px; background: rgba(99, 102, 241, 0.08); filter: blur(50px); border-radius: 50%;"></div>
                        
                        <h4 style="color: white; font-size: 16px; font-weight: 700; margin-bottom: 30px; text-transform: uppercase; letter-spacing: 1px;"><i class="fas fa-project-diagram" style="color: #ff8a65; margin-right: 8px;"></i> Connection Topology</h4>
                        
                        <!-- Network Graph -->
                        <div style="display: flex; align-items: center; justify-content: space-between; position: relative; padding: 20px 0; max-width: 320px; margin: 0 auto; width: 100%;">
                            <!-- Node 1: MikroTik -->
                            <div style="display: flex; flex-direction: column; align-items: center; gap: 8px; z-index: 2;">
                                <div style="width: 56px; height: 56px; border-radius: 50%; background: #1e293b; border: 2px solid rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; font-size: 20px; color: #94a3b8; box-shadow: 0 4px 15px rgba(0,0,0,0.5);">
                                    <i class="fas fa-server"></i>
                                </div>
                                <span style="font-size: 11px; font-weight: 700; color: var(--text-muted);">Local Router</span>
                            </div>

                            <!-- Glowing Tunnel Path -->
                            <div style="flex: 1; height: 4px; background: rgba(255,255,255,0.05); position: relative; margin: 0 -5px; z-index: 1; border-radius: 2px;">
                                <!-- Pulsing tunnel wave -->
                                <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(90deg, #ff8a65, #6366f1); border-radius: 2px; box-shadow: 0 0 10px #ff8a65;"></div>
                                <!-- Moving glowing signal dot -->
                                <div style="position: absolute; width: 8px; height: 8px; background: white; border-radius: 50%; top: -2px; box-shadow: 0 0 12px white; animation: signalMove 2s infinite linear;"></div>
                            </div>

                            <!-- Node 2: VPN Cloud -->
                            <div style="display: flex; flex-direction: column; align-items: center; gap: 8px; z-index: 2;">
                                <div style="width: 68px; height: 68px; border-radius: 50%; background: linear-gradient(135deg, #ff8a65 0%, #6366f1 100%); border: 2px solid white; display: flex; align-items: center; justify-content: center; font-size: 26px; color: white; box-shadow: 0 8px 25px rgba(255,138,101,0.4); animation: pulse 2.5s infinite;">
                                    <i class="fas fa-cloud"></i>
                                </div>
                                <span style="font-size: 12px; font-weight: 800; color: #ff8a65;">Secure VPN</span>
                            </div>

                            <!-- Glowing Tunnel Path -->
                            <div style="flex: 1; height: 4px; background: rgba(255,255,255,0.05); position: relative; margin: 0 -5px; z-index: 1; border-radius: 2px;">
                                <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(90deg, #6366f1, #3b82f6); border-radius: 2px; box-shadow: 0 0 10px #3b82f6;"></div>
                                <div style="position: absolute; width: 8px; height: 8px; background: white; border-radius: 50%; top: -2px; box-shadow: 0 0 12px white; animation: signalMoveReverse 2s infinite linear;"></div>
                            </div>

                            <!-- Node 3: Billing Server -->
                            <div style="display: flex; flex-direction: column; align-items: center; gap: 8px; z-index: 2;">
                                <div style="width: 56px; height: 56px; border-radius: 50%; background: #1e293b; border: 2px solid rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; font-size: 20px; color: #94a3b8; box-shadow: 0 4px 15px rgba(0,0,0,0.5);">
                                    <i class="fas fa-file-invoice-dollar"></i>
                                </div>
                                <span style="font-size: 11px; font-weight: 700; color: var(--text-muted);">Billing Portal</span>
                            </div>
                        </div>

                        <!-- Status Label -->
                        <div style="margin-top: 35px; display: inline-flex; align-items: center; gap: 8px; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); padding: 8px 18px; border-radius: 50px; width: fit-content; margin-left: auto; margin-right: auto;">
                            <span style="width: 8px; height: 8px; background: #10b981; border-radius: 50%; display: inline-block; box-shadow: 0 0 8px #10b981; animation: blink 1.5s infinite;"></span>
                            <span style="font-size: 12px; font-weight: 700; color: #10b981; text-transform: uppercase; letter-spacing: 0.5px;">Active Secure Tunnel</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Other Services (Specialized) -->
    <section class="other-services" id="services" style="padding: 100px 0; background: rgba(15, 23, 42, 0.5);">
        <div class="container">
            <div class="section-header reveal">
                <span class="tagline">Exclusive Solutions</span>
                <h2>Our Service <a href="#services" class="section-anchor">#</a></h2>
                <p>High-speed automation for specialized network setups.</p>
            </div>

            <div class="product-grid">
                <?php if (empty($landing_services)): ?>
                    <p style="grid-column: 1/-1; text-align: center; color: var(--text-muted);">More services coming soon!</p>
                <?php else: ?>
                    <?php foreach ($landing_services as $svc): 
                        // Pick icon based on service title
                        $prod_icon = 'fa-cogs';
                        $lower_title = strtolower($svc['title']);
                        if (strpos($lower_title, 'hotspot') !== false) $prod_icon = 'fa-wifi';
                        elseif (strpos($lower_title, 'pppoe') !== false) $prod_icon = 'fa-network-wired';
                        elseif (strpos($lower_title, 'advance') !== false) $prod_icon = 'fa-microchip';
                        elseif (strpos($lower_title, 'physical') !== false || strpos($lower_title, 'on-site') !== false) $prod_icon = 'fa-truck-fast';
                        
                        // Parse tagline/description 
                        $raw_features = str_replace('\\n', ' • ', $svc['features']);
                        // Clean up markdown style bullet marks
                        $raw_features = preg_replace('/^[-*\s•]+/m', '', $raw_features);
                        $short_desc = $svc['tagline'] . ' — ' . $raw_features;
                    ?>
                        <div class="product-card" id="svc-card-<?= $svc['id'] ?>">
                            <!-- Image Area -->
                            <div class="product-image-area" onclick="toggleCart(<?= htmlspecialchars(json_encode($svc)) ?>)" style="cursor: pointer;">
                                <span class="product-badge"><?= htmlspecialchars($svc['period']) ?></span>
                                <i class="fas <?= $prod_icon ?> main-icon"></i>
                            </div>

                            <!-- Info Area -->
                            <div class="product-info">
                                <div onclick="toggleCart(<?= htmlspecialchars(json_encode($svc)) ?>)" style="cursor: pointer;">
                                    <div class="product-category">ISP Setup & Support</div>
                                    <h3 class="product-title"><?= htmlspecialchars($svc['title']) ?></h3>
                                    <p class="product-description" title="<?= htmlspecialchars($short_desc) ?>"><?= htmlspecialchars($short_desc) ?></p>
                                </div>

                                <div class="product-footer">
                                    <div class="product-price-box">
                                        <span class="product-price-label">Price</span>
                                        <span class="product-price">৳<?= number_format($svc['price']) ?></span>
                                    </div>
                                    <button id="cart-btn-<?= $svc['id'] ?>" onclick="toggleCart(<?= htmlspecialchars(json_encode($svc)) ?>)" 
                                            class="product-action-btn"
                                            style="background: <?= htmlspecialchars($svc['button_color'] ?: 'var(--primary)') ?>;">
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Remote VPN Promo Section -->
    <?php if ($remote_vpn_status === 'on'): ?>
        <section class="vpn-promo-section" style="padding: 100px 0; background: linear-gradient(180deg, rgba(15, 23, 42, 0.2) 0%, rgba(255, 138, 101, 0.03) 50%, rgba(15, 23, 42, 0.2) 100%); position: relative; overflow: hidden;">
            <div class="container">
                <div class="vpn-card glass-panel reveal" style="padding: 60px; border-radius: 36px; border: 1px solid rgba(255,255,255,0.08); background: radial-gradient(circle at 100% 0%, rgba(255, 138, 101, 0.08) 0%, rgba(99, 102, 241, 0.03) 50%, transparent 100%); display: grid; grid-template-columns: 1.2fr 1fr; gap: 48px; align-items: center; box-shadow: 0 30px 60px rgba(0,0,0,0.5);">
                    <div class="vpn-info" style="text-align: left;">
                        <span class="badge-premium" style="background: rgba(255, 138, 101, 0.12); color: #ff8a65; padding: 6px 16px; border-radius: 100px; font-weight: 700; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; display: inline-block; margin-bottom: 20px;">🛡️ Secure Remote Access</span>
                        <h2 style="font-family: 'Outfit', sans-serif; font-size: 38px; font-weight: 800; line-height: 1.2; margin-bottom: 20px; color: #fff; text-align: left;">Need Remote VPN for MikroTik?</h2>
                        <p style="color: var(--text-muted); font-size: 16px; line-height: 1.7; margin-bottom: 30px;">Access your MikroTik router securely and from anywhere with our premium Remote VPN service. 100% uptime and superfast speed connectivity guaranteed!</p>
                        <div style="display: flex; gap: 20px; flex-wrap: wrap; margin-bottom: 10px;">
                            <div style="font-size: 14px; color: #e2e8f0; display: flex; align-items: center; gap: 8px;"><i class="fas fa-check-circle" style="color: #10b981;"></i> 256-bit Encryption</div>
                            <div style="font-size: 14px; color: #e2e8f0; display: flex; align-items: center; gap: 8px;"><i class="fas fa-check-circle" style="color: #10b981;"></i> Zero Lag API Sync</div>
                            <div style="font-size: 14px; color: #e2e8f0; display: flex; align-items: center; gap: 8px;"><i class="fas fa-check-circle" style="color: #10b981;"></i> Multi-Node Redundancy</div>
                        </div>
                    </div>
                    <div class="vpn-action" style="text-align: center; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 15px; background: rgba(255, 255, 255, 0.01); border: 1px solid rgba(255,255,255,0.04); padding: 40px; border-radius: 28px; backdrop-filter: blur(10px);">
                        <div style="width: 80px; height: 80px; background: rgba(255, 138, 101, 0.1); border-radius: 24px; display: flex; align-items: center; justify-content: center; margin-bottom: 10px; font-size: 36px; color: #ff8a65; box-shadow: 0 8px 20px rgba(255, 138, 101, 0.15);"><i class="fas fa-network-wired"></i></div>
                        <span style="font-size: 14px; color: var(--text-muted); font-weight: 500;">Starting from only ৳100/month</span>
                        <a href="https://wa.me/8801700000000" target="_blank" class="btn btn-primary" style="background: linear-gradient(135deg, #ff8a65 0%, #ff6b3d 100%); border: none; box-shadow: 0 8px 25px rgba(255, 138, 101, 0.25); font-weight: 800; font-size: 16px; padding: 15px 40px; border-radius: 14px; width: 100%; text-decoration: none;">
                            <i class="fas fa-comments" style="margin-right: 8px;"></i> Contact Us
                        </a>
                    </div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- FAQ Section -->
    <section class="faq-section" id="faq">
        <div class="container">
            <div class="section-header reveal">
                <span class="tagline">Common Questions</span>
                <h2>Frequently Asked <a href="#faq" class="section-anchor">#</a></h2>
            </div>

            <div class="faq-list">
                <?php foreach ($db_faqs as $f): ?>
                    <div class="faq-item glass-panel reveal">
                        <div class="faq-question">
                            <span><?php echo htmlspecialchars($f['question'] ?? ($f['q'] ?? '')); ?></span>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p style="padding-top:16px;"><?php echo htmlspecialchars($f['answer'] ?? ($f['a'] ?? '')); ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>





    <!-- Client Testimonials / Reviews Section -->
    <section class="testimonials-section" id="testimonials">
        <div class="container">
            <div class="section-header reveal">
                <span class="tagline">Client Success</span>
                <h2>আমাদের গ্রাহকেরা যা বলছেন <a href="#testimonials" class="section-anchor">#</a></h2>
                <p>বাংলাদেশ জুড়ে ৫০০+ ইন্টারনেট সার্ভিস প্রোভাইডার আমাদের সফটওয়্যার অটোমেশনের ওপর আস্থা রাখছেন।</p>
            </div>
        </div>

        <div class="marquee-wrapper">
            <div class="marquee-track">
                <?php 
                $marquee_items = array_merge($landing_testimonials, $landing_testimonials);
                foreach ($marquee_items as $t): 
                ?>
                    <div class="testimonial-card glass-panel">
                        <i class="fas fa-quote-right quote-icon"></i>
                        <p class="testimonial-text">"<?php echo htmlspecialchars($t['quote']); ?>"</p>
                        <div class="client-info">
                            <div class="client-avatar"><i class="fas fa-user"></i></div>
                            <div class="client-meta">
                                <h4><?php echo htmlspecialchars($t['name']); ?></h4>
                                <span><?php echo htmlspecialchars($t['designation']); ?></span>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>


    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-info">
                    <div style="display: flex; align-items: flex-start; gap: 15px; margin-bottom: 24px;">
                        <a href="#" class="footer-logo">
                            <?php if (!empty($logo_url)): ?>
                                <img src="<?= htmlspecialchars($logo_url) ?>" alt="<?= htmlspecialchars($site_name) ?> Logo" style="height: 48px; display: block; margin-bottom: 10px;">
                            <?php endif; ?>
                            <span><?php echo htmlspecialchars($site_name); ?></span>
                        </a>
                        <?php if (isset($_SESSION['admin_logged_in'])): ?>
                            <a href="<?= base_url('admin/cms/footer') ?>" class="edit-link" title="Edit Footer Info" style="color: var(--primary); font-size: 14px; margin-top: 8px;">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                        <?php endif; ?>
                    </div>
                    <p><?php echo htmlspecialchars($settings['about_content'] ?? 'Building the next generation of ISP management tools.'); ?>
                    </p>
                    <div style="margin-top: 15px; font-size: 14px; color: var(--text-muted);">
                        <?php if (!empty($settings['contact_phone'])): ?>
                            <p><i class="fas fa-phone" style="margin-right: 8px;"></i>
                                <?php echo htmlspecialchars($settings['contact_phone']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($settings['contact_email'])): ?>
                            <p><i class="fas fa-envelope" style="margin-right: 8px;"></i>
                                <?php echo htmlspecialchars($settings['contact_email']); ?></p>
                        <?php endif; ?>
                        <?php if (!empty($settings['contact_address'])): ?>
                            <p><i class="fas fa-map-marker-alt" style="margin-right: 8px;"></i>
                                <?php echo htmlspecialchars($settings['contact_address']); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="social-links">
                        <?php if (!empty($settings['social_facebook'])): ?>
                            <a href="<?php echo htmlspecialchars($settings['social_facebook']); ?>" target="_blank"><i
                                    class="fab fa-facebook"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($settings['social_twitter'])): ?>
                            <a href="<?php echo htmlspecialchars($settings['social_twitter']); ?>" target="_blank"><i
                                    class="fab fa-twitter"></i></a>
                        <?php endif; ?>
                        <?php if (!empty($settings['social_instagram'])): ?>
                            <a href="<?php echo htmlspecialchars($settings['social_instagram']); ?>" target="_blank"><i
                                    class="fab fa-instagram"></i></a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="footer-nav">
                    <h4>Company</h4>
                    <a href="#">About Us</a>
                    <a href="<?= base_url('login') ?>">Client Portal</a>
                    <a href="register.php">Register</a>
                </div>
                <div class="footer-nav">
                    <h4>Legals</h4>
                    <a href="#">Privacy Policy</a>
                    <a href="#">Terms of Service</a>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($site_name); ?>. All rights reserved.</p>
                <p>Designed by NUR-LAB</p>
            </div>
        </div>
    </footer>
    
    <!-- Floating Cart Button -->
    <div class="floating-cart-btn" onclick="openCartDrawer()" id="cartFloatingBtn" style="display: none;">
        <i class="fas fa-shopping-bag"></i>
        <span class="cart-badge" id="cart-floating-count" style="display: none;">0</span>
    </div>

    <!-- Shopping Cart Drawer -->
    <div id="cartDrawer" class="cart-drawer">
        <div class="cart-header">
            <h3 style="color: white; font-family: 'Outfit', sans-serif; font-size: 18px; margin: 0; display: flex; align-items: center; gap: 8px;"><i class="fas fa-shopping-cart" style="color: var(--primary);"></i> Shopping Cart</h3>
            <button onclick="closeCartDrawer()" style="background: none; border: none; color: #94a3b8; font-size: 24px; cursor: pointer;">&times;</button>
        </div>
        <div class="cart-body" id="cartItemsList">
            <div style="text-align: center; padding: 40px 0; color: #64748b;">
                <i class="fas fa-shopping-basket" style="font-size: 32px; opacity: 0.3; display: block; margin-bottom: 12px;"></i>
                Your cart is empty.
            </div>
        </div>
        <div class="cart-footer">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <span style="color: #94a3b8; font-weight: 600;">Total Price:</span>
                <span style="color: white; font-size: 20px; font-weight: 800;" id="cartTotalDisplay">৳0</span>
            </div>
            <button onclick="openCheckoutModal()" id="cartCheckoutBtn" class="btn btn-primary" style="width: 100%; padding: 14px; border-radius: 12px; font-weight: 700; border: none; cursor: pointer; background: linear-gradient(135deg, var(--primary) 0%, #ff8a65 100%); width: 100%;" disabled>
                Proceed to Checkout
            </button>
        </div>
    </div>

    <!-- Service Order Checkout Modal -->
    <div id="serviceOrderModal" class="modal" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); align-items: center; justify-content: center; padding: 20px;">
        <div class="modal-content glass-panel reveal active" style="max-width: 500px; width: 100%; padding: 32px; border-radius: 24px; position: relative; background: var(--dark-surface); border: 1px solid var(--glass-border);">
            <button onclick="closeOrderModal()" style="position: absolute; right: 20px; top: 20px; background: none; border: none; color: #94a3b8; font-size: 24px; cursor: pointer; transition: 0.2s;" onmouseover="this.style.color='white'" onmouseout="this.style.color='#94a3b8'">&times;</button>
            <h3 style="font-family: 'Outfit', sans-serif; font-size: 22px; font-weight: 800; color: white; margin-bottom: 8px;">Checkout Order</h3>
            <div style="max-height: 120px; overflow-y: auto; background: rgba(0,0,0,0.2); padding: 12px; border-radius: 12px; margin-bottom: 15px; border: 1px solid rgba(255,255,255,0.05);">
                <p style="color: #94a3b8; font-size: 12px; margin: 0 0 6px 0; font-weight: 700; text-transform: uppercase;">Selected Services:</p>
                <ul id="checkoutItemsList" style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 4px; font-size: 13px; color: white; font-weight: 600;">
                </ul>
            </div>
            <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 24px; line-height: 1.5;">Total checkout price: <strong id="modal_price_display" style="color: #ff8a65; font-size: 18px; font-weight: 800;">৳0</strong></p>
            
            <form id="orderForm" style="display: flex; flex-direction: column; gap: 16px;">
                <input type="hidden" name="service_name" id="service_name_input" value="STARLINK + MIKROTIK HOTSPOT WIFI ZONE">
                <input type="hidden" name="package_name" id="package_name_input" value="">
                <input type="hidden" name="price" id="price_input" value="">
                
                <div class="form-group" style="margin-bottom: 8px;">
                    <label class="form-label" style="display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #94a3b8; margin-bottom: 8px;">Your Company Name</label>
                    <input type="text" name="customer_name" style="width: 100%; padding: 12px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;" placeholder="e.g. Speedlink Internet" required>
                </div>
                
                <div class="form-group" style="margin-bottom: 8px;">
                    <label class="form-label" style="display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #94a3b8; margin-bottom: 8px;">Contact Phone (WhatsApp)</label>
                    <input type="text" name="phone" style="width: 100%; padding: 12px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;" placeholder="e.g. 01700000000" required>
                </div>

                <div class="form-group" style="margin-bottom: 8px;">
                    <label class="form-label" style="display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #94a3b8; margin-bottom: 8px;">Email Address</label>
                    <input type="email" name="email" style="width: 100%; padding: 12px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;" placeholder="e.g. info@domain.com" required>
                </div>

                <div class="form-group" style="margin-bottom: 8px;">
                    <label class="form-label" style="display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #94a3b8; margin-bottom: 8px;">Payment Method</label>
                    <select name="payment_method" style="width: 100%; padding: 12px; border-radius: 12px; background: rgba(15, 23, 42, 0.95); border: 1px solid rgba(255,255,255,0.1); color: white; cursor: pointer;">
                        <?php if (($settings['uddoktapay_status'] ?? 'disabled') === 'enabled'): ?>
                            <option value="UddoktaPay" style="background: var(--dark-surface);">Online Payment (bKash / Nagad / Rocket - UddoktaPay)</option>
                        <?php endif; ?>
                        <?php if (($settings['paystation_status'] ?? 'disabled') === 'enabled'): ?>
                            <option value="Paystation" style="background: var(--dark-surface);">Online Payment (Paystation)</option>
                        <?php endif; ?>
                        <?php if (($settings['piprapay_status'] ?? 'disabled') === 'enabled'): ?>
                            <option value="PipraPay" style="background: var(--dark-surface);">Online Payment (PipraPay)</option>
                        <?php endif; ?>
                        <?php if (($settings['aamarpay_status'] ?? 'disabled') === 'enabled'): ?>
                            <option value="AamarPay" style="background: var(--dark-surface);">Online Payment (AamarPay)</option>
                        <?php endif; ?>
                        <?php if (($settings['eps_status'] ?? 'disabled') === 'enabled'): ?>
                            <option value="EPS" style="background: var(--dark-surface);">Online Payment (EPS)</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group" style="margin-bottom: 16px;">
                    <label class="form-label" style="display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #94a3b8; margin-bottom: 8px;">Additional Instructions</label>
                    <textarea name="notes" style="width: 100%; padding: 12px; border-radius: 12px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white; resize: none;" rows="2" placeholder="Any special requests?"></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block" style="padding: 15px; background: #ff8a65; border: none; font-weight: 700; width: 100%; border-radius: 12px; color: white; cursor: pointer;">Confirm Order & Pay</button>
            </form>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // Post-payment notifications
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.has('status')) {
            const status = urlParams.get('status');
            const msg = urlParams.get('msg') || (status === 'success' ? 'Payment processed successfully!' : 'Payment was cancelled or failed.');
            alert(msg);
            // Clean up URL
            window.history.replaceState({}, document.title, window.location.pathname);
        }

        // Mobile Menu Toggle
        const mobileToggle = document.querySelector('.mobile-toggle');
        const navLinks = document.querySelector('.nav-links');

        mobileToggle.addEventListener('click', () => {
            navLinks.classList.toggle('mobile-active');
        });

        // Mobile Dropdown toggle listener
        document.querySelectorAll('.dropdown-trigger').forEach(trigger => {
            trigger.addEventListener('click', (e) => {
                if (window.innerWidth <= 992) {
                    e.preventDefault();
                    e.stopPropagation();
                    const dropdown = trigger.parentElement;
                    dropdown.classList.toggle('active');
                }
            });
        });

        // FAQ Accordion
        document.querySelectorAll('.faq-item').forEach(item => {
            item.addEventListener('click', () => {
                const isOpen = item.classList.contains('faq-open');

                // Close all other items
                document.querySelectorAll('.faq-item').forEach(other => {
                    other.classList.remove('faq-open');
                    other.querySelector('.faq-answer').style.maxHeight = null;
                });

                if (!isOpen) {
                    item.classList.add('faq-open');
                    const answer = item.querySelector('.faq-answer');
                    answer.style.maxHeight = answer.scrollHeight + "px";
                }
            });
        });

        // Billing Toggle Logic
        const billingToggle = document.getElementById('billing-toggle');
        const priceAmounts = document.querySelectorAll('.amount');
        const periods = document.querySelectorAll('.period');
        const durationTexts = document.querySelectorAll('.duration-text');

        if (billingToggle) {
            billingToggle.addEventListener('change', () => {
                const isYearly = billingToggle.checked;

                priceAmounts.forEach(amount => {
                    const monthly = amount.getAttribute('data-monthly');
                    const yearly = amount.getAttribute('data-yearly');
                    amount.textContent = isYearly ? parseInt(yearly).toLocaleString() : parseInt(monthly).toLocaleString();
                });

                periods.forEach(period => {
                    period.textContent = isYearly ? period.getAttribute('data-yearly') : period.getAttribute('data-monthly');
                });

                durationTexts.forEach(text => {
                    text.textContent = isYearly ? text.getAttribute('data-yearly') : text.getAttribute('data-monthly');
                });
            });
        }

        // Intersection Observer for Reveal Animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('active');
                }
            });
        }, observerOptions);

        document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

        // Smooth Scrolling with Navbar Offset
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                const targetId = this.getAttribute('href');
                if (targetId === '#') return;
                
                const targetElement = document.querySelector(targetId);
                if (targetElement) {
                    e.preventDefault();
                    
                    const navbarHeight = 100; // Estimated height with margins
                    const targetPosition = targetElement.getBoundingClientRect().top + window.pageYOffset - navbarHeight;
                    
                    window.scrollTo({
                        top: targetPosition,
                        behavior: 'smooth'
                    });
                    
                    // Update URL hash without jumping
                    history.pushState(null, null, targetId);
                }
            });
        });

        // eCommerce Cart State Management
        let cart = [];

        function toggleCart(service) {
            const index = cart.findIndex(item => item.id === service.id);
            const card = document.getElementById(`svc-card-${service.id}`);
            const btn = document.getElementById(`cart-btn-${service.id}`);

            if (index === -1) {
                // Add to cart
                cart.push(service);
                if (card) card.classList.add('selected');
                if (btn) {
                    btn.innerHTML = `<i class="fas fa-check"></i> Added`;
                    btn.style.background = '#10b981';
                }
            } else {
                // Remove from cart
                cart.splice(index, 1);
                if (card) card.classList.remove('selected');
                if (btn) {
                    btn.innerHTML = `<i class="fas fa-cart-plus"></i> Add to Cart`;
                    btn.style.background = service.button_color || 'var(--primary)';
                }
            }
            updateCartUI();
        }

        function updateCartUI() {
            const count = cart.length;
            const badge = document.getElementById('cart-floating-count');
            const floatingBtn = document.getElementById('cartFloatingBtn');
            
            if (count > 0) {
                badge.textContent = count;
                badge.style.display = 'flex';
                floatingBtn.style.display = 'flex';
                document.getElementById('cartCheckoutBtn').disabled = false;
            } else {
                badge.style.display = 'none';
                floatingBtn.style.display = 'none';
                document.getElementById('cartCheckoutBtn').disabled = true;
            }

            // Render list
            const listContainer = document.getElementById('cartItemsList');
            if (count === 0) {
                listContainer.innerHTML = `
                    <div style="text-align: center; padding: 40px 0; color: #64748b;">
                        <i class="fas fa-shopping-basket" style="font-size: 32px; opacity: 0.3; display: block; margin-bottom: 12px;"></i>
                        Your cart is empty.
                    </div>
                `;
                document.getElementById('cartTotalDisplay').textContent = '৳0';
                return;
            }

            let html = '';
            let total = 0;
            cart.forEach(item => {
                total += parseFloat(item.price);
                html += `
                    <div class="cart-item">
                        <div style="flex: 1; min-width: 0;">
                            <div class="cart-item-title">${escapeHTML(item.title)}</div>
                            <div class="cart-item-price">৳${parseFloat(item.price).toLocaleString()}</div>
                        </div>
                        <button onclick='removeFromCart(${item.id})' class="cart-remove-btn"><i class="fas fa-trash-alt"></i></button>
                    </div>
                `;
            });
            listContainer.innerHTML = html;
            document.getElementById('cartTotalDisplay').textContent = '৳' + total.toLocaleString();
        }

        function removeFromCart(id) {
            const index = cart.findIndex(item => item.id === id);
            if (index !== -1) {
                const service = cart[index];
                cart.splice(index, 1);
                const card = document.getElementById(`svc-card-${id}`);
                const btn = document.getElementById(`cart-btn-${id}`);
                if (card) card.classList.remove('selected');
                if (btn) {
                    btn.innerHTML = `<i class="fas fa-cart-plus"></i> Add to Cart`;
                    btn.style.background = service.button_color || 'var(--primary)';
                }
                updateCartUI();
            }
        }

        function openCartDrawer() {
            document.getElementById('cartDrawer').classList.add('open');
        }

        function closeCartDrawer() {
            document.getElementById('cartDrawer').classList.remove('open');
        }

        function escapeHTML(str) {
            return str.replace(/[&<>'"]/g, 
                tag => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[tag] || tag)
            );
        }

        function openCheckoutModal() {
            closeCartDrawer();
            
            const titles = cart.map(item => item.title).join(', ');
            let total = 0;
            const listHtml = cart.map(item => {
                total += parseFloat(item.price);
                return `<li><i class="fas fa-check-circle" style="color: #10b981; margin-right: 6px;"></i> ${escapeHTML(item.title)} - ৳${parseFloat(item.price).toLocaleString()}</li>`;
            }).join('');

            document.getElementById('service_name_input').value = 'STARLINK + MIKROTIK HOTSPOT WIFI ZONE';
            document.getElementById('package_name_input').value = titles;
            document.getElementById('price_input').value = total;

            document.getElementById('checkoutItemsList').innerHTML = listHtml;
            document.getElementById('modal_price_display').textContent = '৳' + total.toLocaleString();
            
            document.getElementById('serviceOrderModal').style.display = 'flex';
        }

        function closeOrderModal() {
            document.getElementById('serviceOrderModal').style.display = 'none';
        }

        // Handle Service Order Form Submission
        const orderForm = document.getElementById('orderForm');
        if (orderForm) {
            orderForm.addEventListener('submit', function (e) {
                e.preventDefault();
                const submitBtn = this.querySelector('button[type="submit"]');
                const originalText = submitBtn.textContent;
                submitBtn.disabled = true;
                submitBtn.textContent = 'Processing...';

                const formData = new FormData(this);
                fetch('service_order_process.php', {
                    method: 'POST',
                    body: formData
                })
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'success') {
                        if (data.payment_url) {
                            window.location.href = data.payment_url;
                        } else {
                            alert(data.message);
                            closeOrderModal();
                            orderForm.reset();
                            cart = [];
                            updateCartUI();
                            document.querySelectorAll('.product-card').forEach(c => c.classList.remove('selected'));
                            document.querySelectorAll('.product-card button').forEach(b => {
                                b.innerHTML = `<i class="fas fa-cart-plus"></i> Add to Cart`;
                                b.style.background = '';
                            });
                        }
                    } else {
                        alert(data.message);
                    }
                })
                .catch(err => {
                    alert('An error occurred. Please try again.');
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.textContent = originalText;
                });
            });
        }

        // Close modal when clicking outside
        window.addEventListener('click', (e) => {
            const orderModal = document.getElementById('serviceOrderModal');
            if (e.target === orderModal) {
                closeOrderModal();
            }
        });

        // Slideshow Navigation & Control
        let currentSlide = 0;
        const totalSlides = <?= isset($demo_slides) ? count($demo_slides) : 0 ?>;
        
        function updateSlider() {
            const slider = document.querySelector('.demo-slider');
            if (slider) {
                slider.style.transform = `translateX(-${currentSlide * 100}%)`;
                
                // Update bullets
                document.querySelectorAll('.slider-bullets .bullet').forEach((bullet, index) => {
                    bullet.classList.toggle('active', index === currentSlide);
                });
            }
        }
        
        function goToSlide(index) {
            currentSlide = index;
            updateSlider();
            resetAutoSlide();
        }
        
        function nextSlide() {
            if (totalSlides > 0) {
                currentSlide = (currentSlide + 1) % totalSlides;
                updateSlider();
            }
        }
        
        function prevSlide() {
            if (totalSlides > 0) {
                currentSlide = (currentSlide - 1 + totalSlides) % totalSlides;
                updateSlider();
            }
        }
        
        // Auto slide
        let autoSlideInterval = setInterval(nextSlide, 5000);
        function resetAutoSlide() {
            clearInterval(autoSlideInterval);
            autoSlideInterval = setInterval(nextSlide, 5000);
        }

        // Hero Slideshow Navigation & Control
        let currentHeroSlide = 0;
        const totalHeroSlides = <?= count($hero_slides) ?>;
        
        const globalSeo = {
            title: <?= json_encode($seo_title) ?>,
            description: <?= json_encode($seo_desc) ?>,
            keywords: <?= json_encode($seo_keys) ?>
        };
        
        const heroSlidesSeo = <?= json_encode(array_map(function($slide) {
            return [
                'seo_title' => $slide['seo_title'] ?? '',
                'seo_description' => $slide['seo_description'] ?? '',
                'seo_keywords' => $slide['seo_keywords'] ?? ''
            ];
        }, $hero_slides)) ?>;
        
        function updateHeroSlider() {
            const wrapper = document.getElementById('heroSlidesWrapper');
            if (wrapper) {
                wrapper.style.transform = `translateX(-${currentHeroSlide * 100}%)`;
                
                // Update tabs
                const tabs = document.querySelectorAll('#heroSliderTabs .nav-tab');
                tabs.forEach((tab, index) => {
                    tab.classList.toggle('active', index === currentHeroSlide);
                });
                
                // Update progress line
                const progressLine = document.getElementById('heroProgressLine');
                if (progressLine && totalHeroSlides > 0) {
                    const percentPerSlide = 100 / totalHeroSlides;
                    progressLine.style.width = `${percentPerSlide}%`;
                    progressLine.style.left = `${currentHeroSlide * percentPerSlide}%`;
                }

                // Dynamically update SEO Metadata in the browser head
                if (heroSlidesSeo && heroSlidesSeo[currentHeroSlide]) {
                    const currentSeo = heroSlidesSeo[currentHeroSlide];
                    const activeTitle = currentSeo.seo_title ? currentSeo.seo_title : globalSeo.title;
                    const activeDesc = currentSeo.seo_description ? currentSeo.seo_description : globalSeo.description;
                    const activeKeys = currentSeo.seo_keywords ? currentSeo.seo_keywords : globalSeo.keywords;

                    if (activeTitle) document.title = activeTitle;
                    
                    const metaDesc = document.querySelector('meta[name="description"]');
                    if (metaDesc && activeDesc) metaDesc.setAttribute('content', activeDesc);
                    
                    const metaKeys = document.querySelector('meta[name="keywords"]');
                    if (metaKeys && activeKeys) metaKeys.setAttribute('content', activeKeys);
                }
            }
        }
        
        function goToHeroSlide(index) {
            currentHeroSlide = index;
            updateHeroSlider();
            resetAutoHeroSlide();
        }
        
        function nextHeroSlide() {
            if (totalHeroSlides > 0) {
                currentHeroSlide = (currentHeroSlide + 1) % totalHeroSlides;
                updateHeroSlider();
            }
        }
        
        function prevHeroSlide() {
            if (totalHeroSlides > 0) {
                currentHeroSlide = (currentHeroSlide - 1 + totalHeroSlides) % totalHeroSlides;
                updateHeroSlider();
            }
        }
        
        let autoHeroSlideInterval = null;
        if (totalHeroSlides > 1) {
            autoHeroSlideInterval = setInterval(nextHeroSlide, 6000);
        }
        
        function resetAutoHeroSlide() {
            if (autoHeroSlideInterval) {
                clearInterval(autoHeroSlideInterval);
                autoHeroSlideInterval = setInterval(nextHeroSlide, 6000);
            }
        }
    </script>

    <!-- html2canvas library for photocard generator -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

    <!-- Photo Card Share Modal -->
    <div id="photoCardModal" class="photocard-modal" style="display: none;">
        <div class="photocard-modal-content glass-panel">
            <div class="photocard-modal-header">
                <h3><i class="fas fa-magic"></i> Custom Photo Card Creator</h3>
                <button onclick="closeShareModal()" class="close-btn">&times;</button>
            </div>
            <div class="photocard-modal-body">
                <!-- Left Side: Live Preview -->
                <div class="photocard-preview-container">
                    <div id="photoCardExport" class="photo-card theme-midnight">
                        
                        <!-- Header -->
                        <div class="card-header" style="margin-bottom: 8px;">
                            <div class="card-brand">
                                <img src="<?php echo htmlspecialchars($logo_url); ?>" alt="Logo" class="card-logo" onerror="this.style.display='none'">
                                <span class="card-site-name" style="font-size: 16px; letter-spacing: -0.3px; font-weight: 800;"><?php echo htmlspecialchars($site_name); ?></span>
                            </div>
                            <div class="card-badge" style="font-size: 11px; padding: 4px 12px; background: rgba(16, 185, 129, 0.15); border: 1px solid rgba(16, 185, 129, 0.3); color: #10b981;">🏆 #1 ISP Software</div>
                        </div>
                        
                        <!-- Hero Section -->
                        <div class="card-hero" style="margin-top: 0; margin-bottom: 6px;">
                            <h2 style="font-size: 17px; margin-bottom: 6px; font-weight: 800; line-height: 1.25; color: #ffffff;"><?php echo htmlspecialchars($hero_title); ?></h2>
                            <div class="card-custom-text-display" id="previewCustomText" style="font-size: 10.5px; padding: 6px 10px; margin-bottom: 4px; border-left: 3px solid var(--primary); background: rgba(255,255,255,0.02);">🚀 Starlink দিয়ে ইন্টারনেট ব্যবসা করছেন? Nur Lab ISP Software দিয়ে আপনার ব্যবসা করুন সম্পূর্ণ অটোমেটেড—অটো ইউজার, রিচার্জ, বিলিং, SMS নোটিফিকেশন ও পেমেন্ট। সময় বাঁচান, ব্যবসা বাড়ান! 📡💼</div>
                        </div>

                        <!-- How It Works Section (Horizontal Layout) -->
                        <div style="margin-top: 4px;">
                            <div class="card-section-title" style="margin-top: 0; margin-bottom: 4px; font-size: 9.5px;">📋 যেভাবে কাজ করে (How It Works)</div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 8px;">
                                <div style="display: flex; align-items: center; gap: 6px; padding: 5px 8px; background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.04); border-radius: 8px;">
                                    <span style="background: rgba(16, 185, 129, 0.15); color: #10b981; font-size: 9px; font-weight: 700; width: 14px; height: 14px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">1</span>
                                    <span style="color: white; font-size: 9.5px; font-weight: 600;">কোম্পানি সেটআপ</span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 6px; padding: 5px 8px; background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.04); border-radius: 8px;">
                                    <span style="background: rgba(16, 185, 129, 0.15); color: #10b981; font-size: 9px; font-weight: 700; width: 14px; height: 14px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">2</span>
                                    <span style="color: white; font-size: 9.5px; font-weight: 600;">রাউটার কানেক্ট</span>
                                </div>
                                <div style="display: flex; align-items: center; gap: 6px; padding: 5px 8px; background: rgba(255, 255, 255, 0.02); border: 1px solid rgba(255, 255, 255, 0.04); border-radius: 8px;">
                                    <span style="background: rgba(16, 185, 129, 0.15); color: #10b981; font-size: 9px; font-weight: 700; width: 14px; height: 14px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">3</span>
                                    <span style="color: white; font-size: 9.5px; font-weight: 600;">অটো-বিলিং শুরু</span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Features Grid (Dynamic from DB) - 3 Columns -->
                        <div style="margin-top: 6px;">
                            <div class="card-section-title" style="margin-top: 0; margin-bottom: 4px; font-size: 9.5px;">⚡ Core Features</div>
                            <div class="card-features-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 5px;">
                                <?php foreach ($db_features as $f): ?>
                                    <div class="card-feature-item" style="padding: 4px 6px; display: flex; align-items: center; gap: 5px; background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255,255,255,0.05); border-radius: 6px; overflow: hidden; white-space: nowrap;">
                                        <i class="fas <?php echo htmlspecialchars($f['icon']); ?>" style="color: #10b981; font-size: 9px; flex-shrink: 0;"></i>
                                        <span style="color: #e2e8f0; font-size: 9px; font-weight: 500; text-overflow: ellipsis; overflow: hidden;"><?php echo htmlspecialchars($f['title']); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Footer -->
                        <div class="card-footer" style="margin-top: 6px; padding-top: 8px;">
                            <div class="card-footer-item">
                                <i class="fas fa-globe"></i>
                                <span id="previewSiteLink"><?php echo htmlspecialchars($_SERVER['HTTP_HOST']); ?></span>
                            </div>
                            <div class="card-footer-item">
                                <i class="fab fa-whatsapp"></i>
                                <span id="previewWhatsApp"><?php echo htmlspecialchars($settings['contact_phone'] ?? '+880 1234 567890'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Right Side: Controls -->
                <div class="photocard-controls">
                    <div class="control-group">
                        <label for="cardTheme">Card Theme Style</label>
                        <div class="theme-selector">
                            <button onclick="setCardTheme('midnight', event)" class="theme-btn active" style="background: linear-gradient(135deg, #0f172a, #1e293b);"></button>
                            <button onclick="setCardTheme('cyberpunk', event)" class="theme-btn" style="background: linear-gradient(135deg, #120c1f, #311145);"></button>
                            <button onclick="setCardTheme('emerald', event)" class="theme-btn" style="background: linear-gradient(135deg, #022c22, #064e3b);"></button>
                            <button onclick="setCardTheme('sunset', event)" class="theme-btn" style="background: linear-gradient(135deg, #1e1b4b, #431407);"></button>
                        </div>
                    </div>
                    
                    <div class="control-group">
                        <label for="cardCustomText">Custom Message</label>
                        <textarea id="cardCustomText" oninput="updateCardText()" placeholder="Write a special offer, coupon, or customized text here..." maxlength="250">🚀 Starlink দিয়ে ইন্টারনেট ব্যবসা করছেন? Nur Lab ISP Software দিয়ে আপনার ব্যবসা করুন সম্পূর্ণ অটোমেটেড—অটো ইউজার, রিচার্জ, বিলিং, SMS নোটিফিকেশন ও পেমেন্ট। সময় বাঁচান, ব্যবসা বাড়ান! 📡💼</textarea>
                    </div>
                    
                    <div class="control-group">
                        <label for="cardWhatsApp">WhatsApp Contact</label>
                        <input type="text" id="cardWhatsApp" oninput="updateCardWhatsApp()" value="<?php echo htmlspecialchars($settings['contact_phone'] ?? '+880 1234 567890'); ?>" placeholder="Enter WhatsApp number">
                    </div>
                    
                    <div class="control-group">
                        <label for="cardSiteLink">Site Link / Domain</label>
                        <input type="text" id="cardSiteLink" oninput="updateCardSiteLink()" value="<?php echo htmlspecialchars($_SERVER['HTTP_HOST']); ?>" placeholder="Enter Site Link">
                    </div>
                    
                    <div class="action-buttons" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-top: 10px;">
                        <button onclick="downloadCard()" class="btn btn-primary" id="downloadBtn" style="grid-column: span 2; padding: 12px; cursor: pointer; border-radius: 12px; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; gap: 8px;">
                            <i class="fas fa-download"></i> Download PNG Image
                        </button>
                        <button onclick="copyCardImage()" class="btn btn-secondary" id="copyImgBtn" style="padding: 12px; cursor: pointer; border-radius: 12px; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; gap: 8px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;">
                            <i class="fas fa-copy"></i> Copy Image
                        </button>
                        <button onclick="copyPromoText()" class="btn btn-secondary" id="copyTxtBtn" style="padding: 12px; cursor: pointer; border-radius: 12px; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; gap: 8px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;">
                            <i class="fas fa-file-text"></i> Copy Text
                        </button>
                        <button onclick="shareCard()" class="btn btn-secondary" id="shareBtn" style="grid-column: span 2; padding: 12px; cursor: pointer; border-radius: 12px; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; gap: 8px; background: rgba(255,255,255,0.05); border: 1px solid rgba(255,255,255,0.1); color: white;">
                            <i class="fas fa-share-nodes"></i> Share Card (Mobile)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        /* Photo Card Creator Modal CSS */
        .photocard-modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(15, 23, 42, 0.8);
            backdrop-filter: blur(12px);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .photocard-modal-content {
            background: rgba(15, 23, 42, 0.95);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
            width: 100%;
            max-width: 900px;
            max-height: 90vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            animation: modalFadeIn 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        .photocard-modal-header {
            padding: 20px 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .photocard-modal-header h3 {
            margin: 0;
            font-family: 'Outfit', sans-serif;
            font-size: 20px;
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .photocard-modal-header h3 i {
            color: #10b981;
        }
        .photocard-modal-header .close-btn {
            background: none;
            border: none;
            color: #94a3b8;
            font-size: 28px;
            cursor: pointer;
            transition: color 0.2s;
            line-height: 1;
        }
        .photocard-modal-header .close-btn:hover {
            color: white;
        }
        .photocard-modal-body {
            padding: 24px;
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 32px;
            overflow-y: auto;
        }
        @media (max-width: 768px) {
            .photocard-modal-body {
                grid-template-columns: 1fr;
                gap: 24px;
            }
        }
        .photocard-preview-container {
            display: flex;
            justify-content: center;
            align-items: center;
            background: rgba(0, 0, 0, 0.2);
            border-radius: 16px;
            padding: 16px;
            border: 1px dashed rgba(255, 255, 255, 0.1);
        }
        
        /* The actual card layout */
        .photo-card {
            width: 500px;
            height: 500px;
            position: relative;
            border-radius: 20px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 20px;
            box-sizing: border-box;
            font-family: 'Inter', sans-serif;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
            z-index: 1;
        }
        
        /* Themes */
        .theme-midnight {
            background: linear-gradient(135deg, #090d16 0%, #151e33 100%);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .theme-cyberpunk {
            background: linear-gradient(135deg, #0f071a 0%, #2e0e47 100%);
            border: 1px solid rgba(236, 72, 153, 0.2);
        }
        .theme-emerald {
            background: linear-gradient(135deg, #022019 0%, #064433 100%);
            border: 1px solid rgba(16, 185, 129, 0.2);
        }
        .theme-sunset {
            background: linear-gradient(135deg, #1a102f 0%, #3e0c03 100%);
            border: 1px solid rgba(249, 115, 22, 0.2);
        }
        
        .photo-card .card-glow-1 {
            position: absolute;
            top: -50px;
            left: -50px;
            width: 200px;
            height: 200px;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.35;
            pointer-events: none;
            z-index: -1;
        }
        .photo-card .card-glow-2 {
            position: absolute;
            bottom: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.35;
            pointer-events: none;
            z-index: -1;
        }
        
        .theme-midnight .card-glow-1 { background: #3b82f6; }
        .theme-midnight .card-glow-2 { background: #10b981; }
        
        .theme-cyberpunk .card-glow-1 { background: #d946ef; }
        .theme-cyberpunk .card-glow-2 { background: #06b6d4; }
        
        .theme-emerald .card-glow-1 { background: #10b981; }
        .theme-emerald .card-glow-2 { background: #84cc16; }
        
        .theme-sunset .card-glow-1 { background: #f97316; }
        .theme-sunset .card-glow-2 { background: #ec4899; }
        
        .photo-card .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .photo-card .card-brand {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .photo-card .card-logo {
            height: 24px;
            width: auto;
            object-fit: contain;
        }
        .photo-card .card-site-name {
            color: white;
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 15px;
            letter-spacing: -0.2px;
        }
        .photo-card .card-badge {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: #fbbf24;
            padding: 4px 10px;
            border-radius: 100px;
            font-size: 10px;
            font-weight: 600;
        }
        .photo-card .card-hero {
            margin-top: 5px;
            text-align: left;
        }
        .photo-card .card-hero h2 {
            color: white;
            font-family: 'Outfit', sans-serif;
            font-size: 16px;
            font-weight: 800;
            line-height: 1.3;
            margin: 0 0 8px 0;
            letter-spacing: -0.3px;
        }
        .photo-card .card-divider {
            height: 2px;
            background: linear-gradient(90deg, #3b82f6, transparent);
            width: 60px;
            margin-bottom: 8px;
        }
        .photo-card .card-custom-text-display {
            color: #e2e8f0;
            font-size: 11px;
            line-height: 1.5;
            background: rgba(255, 255, 255, 0.04);
            border-left: 3px solid #10b981;
            padding: 8px 12px;
            border-radius: 0 10px 10px 0;
            word-break: break-word;
        }
        .card-section-title {
            color: #94a3b8;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin: 12px 0 6px 0;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            padding-bottom: 4px;
        }
        .photo-card .card-features-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: 2px;
        }
        .photo-card .card-feature-item {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            padding: 6px 10px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .photo-card .card-feature-item i {
            color: #10b981;
            font-size: 11px;
        }
        .photo-card .card-feature-item span {
            color: #e2e8f0;
            font-size: 10px;
            font-weight: 500;
        }
        .card-steps-container {
            display: flex;
            flex-direction: column;
            gap: 6px;
            margin-top: 2px;
            text-align: left;
        }
        .card-step-item {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            background: rgba(255, 255, 255, 0.02);
            border-radius: 8px;
            padding: 6px 10px;
            border: 1px solid rgba(255, 255, 255, 0.03);
        }
        .card-step-num {
            background: rgba(16, 185, 129, 0.1);
            color: #10b981;
            font-size: 10px;
            font-weight: 700;
            width: 16px;
            height: 16px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            margin-top: 1px;
        }
        .card-step-content h4 {
            color: white;
            font-size: 10.5px;
            margin: 0 0 2px 0;
            font-weight: 600;
        }
        .card-step-content p {
            color: #94a3b8;
            font-size: 9px;
            margin: 0;
            line-height: 1.3;
        }
        .photo-card .card-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding-top: 10px;
            margin-top: 8px;
        }
        .photo-card .card-footer-item {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #94a3b8;
            font-size: 10px;
        }
        .photo-card .card-footer-item i {
            font-size: 11px;
        }
        .photo-card .card-footer-item:first-child i {
            color: #3b82f6;
        }
        .photo-card .card-footer-item:last-child i {
            color: #25d366;
        }
        
        /* Controls */
        .photocard-controls {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }
        .photocard-controls .control-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            text-align: left;
        }
        .photocard-controls .control-group label {
            color: #94a3b8;
            font-size: 13px;
            font-weight: 500;
        }
        .photocard-controls .control-group textarea {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: white;
            padding: 12px;
            font-family: inherit;
            font-size: 14px;
            resize: none;
            height: 70px;
            outline: none;
            transition: border-color 0.2s;
        }
        .photocard-controls .control-group textarea:focus {
            border-color: var(--primary);
        }
        .photocard-controls .control-group input {
            background: rgba(15, 23, 42, 0.6);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: white;
            padding: 10px 12px;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s;
        }
        .photocard-controls .control-group input:focus {
            border-color: var(--primary);
        }
        .theme-selector {
            display: flex;
            gap: 12px;
        }
        .theme-btn {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            border: 2px solid transparent;
            cursor: pointer;
            transition: all 0.2s;
        }
        .theme-btn.active {
            border-color: white;
            transform: scale(1.1);
        }
        .photocard-controls .action-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 10px;
        }
    </style>

    <script>
        function openShareModal() {
            document.getElementById('photoCardModal').style.display = 'flex';
        }
        function closeShareModal() {
            document.getElementById('photoCardModal').style.display = 'none';
        }
        function updateCardText() {
            const text = document.getElementById('cardCustomText').value;
            document.getElementById('previewCustomText').innerText = text || 'Your custom message here!';
        }
        function updateCardWhatsApp() {
            const wa = document.getElementById('cardWhatsApp').value;
            document.getElementById('previewWhatsApp').innerText = wa || 'WhatsApp Contact';
        }
        function updateCardSiteLink() {
            const site = document.getElementById('cardSiteLink').value;
            document.getElementById('previewSiteLink').innerText = site || 'Site Link';
        }
        function setCardTheme(theme, event) {
            const card = document.getElementById('photoCardExport');
            card.className = `photo-card theme-${theme}`;
            
            document.querySelectorAll('.theme-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            if (event && event.currentTarget) {
                event.currentTarget.classList.add('active');
            }
        }
        function downloadCard() {
            const btn = document.getElementById('downloadBtn');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
            
            const card = document.getElementById('photoCardExport');
            
            html2canvas(card, {
                useCORS: true,
                scale: 2,
                backgroundColor: null
            }).then(canvas => {
                const link = document.createElement('a');
                link.download = 'nurlab-isp-promo.png';
                link.href = canvas.toDataURL('image/png');
                link.click();
                
                btn.disabled = false;
                btn.innerHTML = originalText;
            }).catch(err => {
                console.error(err);
                alert('Could not generate image. Please try again.');
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
        }
        function shareCard() {
            const btn = document.getElementById('shareBtn');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Preparing...';
            
            const card = document.getElementById('photoCardExport');
            
            html2canvas(card, {
                useCORS: true,
                scale: 2,
                backgroundColor: null
            }).then(canvas => {
                canvas.toBlob(blob => {
                    if (!blob) {
                        alert('Could not generate image blob.');
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                        return;
                    }
                    const file = new File([blob], 'nurlab-isp-promo.png', { type: 'image/png' });
                    
                    if (navigator.share && navigator.canShare && navigator.canShare({ files: [file] })) {
                        navigator.share({
                            files: [file],
                            title: 'NUR-LAB ISP Billing & Management',
                            text: document.getElementById('cardCustomText').value
                        }).then(() => {
                            btn.disabled = false;
                            btn.innerHTML = originalText;
                        }).catch(err => {
                            console.log('Share canceled or failed', err);
                            btn.disabled = false;
                            btn.innerHTML = originalText;
                        });
                    } else {
                        const link = document.createElement('a');
                        link.download = 'nurlab-isp-promo.png';
                        link.href = canvas.toDataURL('image/png');
                        link.click();
                        alert('Web Share is not fully supported on this device/browser. The image has been downloaded instead!');
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    }
                }, 'image/png');
            }).catch(err => {
                console.error(err);
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
        }

        function copyCardImage() {
            const btn = document.getElementById('copyImgBtn');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Copying...';
            
            const card = document.getElementById('photoCardExport');
            
            html2canvas(card, {
                useCORS: true,
                scale: 2,
                backgroundColor: null
            }).then(canvas => {
                canvas.toBlob(blob => {
                    if (blob && navigator.clipboard && navigator.clipboard.write) {
                        try {
                            const item = new ClipboardItem({ "image/png": blob });
                            navigator.clipboard.write([item]).then(() => {
                                alert('Card image copied to clipboard! You can now paste (Ctrl+V) it anywhere.');
                                btn.disabled = false;
                                btn.innerHTML = originalText;
                            }).catch(err => {
                                alert('Failed to copy image: ' + err);
                                btn.disabled = false;
                                btn.innerHTML = originalText;
                            });
                        } catch (e) {
                            alert('Failed to copy. Please download the image instead.');
                            btn.disabled = false;
                            btn.innerHTML = originalText;
                        }
                    } else {
                        alert('Clipboard API not fully supported. Please download the image.');
                        btn.disabled = false;
                        btn.innerHTML = originalText;
                    }
                }, 'image/png');
            }).catch(err => {
                alert('Generation failed: ' + err.message);
                btn.disabled = false;
                btn.innerHTML = originalText;
            });
        }

        function copyPromoText() {
            const text = document.getElementById('cardCustomText').value;
            navigator.clipboard.writeText(text).then(() => {
                alert('Promo description text copied to clipboard!');
            }).catch(err => {
                alert('Failed to copy text: ' + err);
            });
        }

        // Close modal when clicking outside content area
        window.addEventListener('click', (e) => {
            const modal = document.getElementById('photoCardModal');
            if (e.target === modal) {
                closeShareModal();
            }
        });
    </script>

    <?php
    $tg_status = isset($settings['telegram_status']) ? trim($settings['telegram_status']) : 'off';
    $telegram_username = isset($settings['telegram_username']) ? trim($settings['telegram_username']) : '';
    $wa_status = isset($settings['whatsapp_status']) ? trim($settings['whatsapp_status']) : 'off';
    $whatsapp_number = isset($settings['whatsapp_number']) ? trim($settings['whatsapp_number']) : '';
    $whatsapp_message = isset($settings['whatsapp_message']) ? trim($settings['whatsapp_message']) : '';
    $tawk_status = isset($settings['tawkto_status']) ? trim($settings['tawkto_status']) : 'off';
    $tawk_embed_code = isset($settings['tawkto_embed_code']) ? trim($settings['tawkto_embed_code']) : '';

    $wa_url = "https://wa.me/" . preg_replace('/[^0-9]/', '', $whatsapp_number);
    if (!empty($whatsapp_message)) {
        $wa_url .= "?text=" . urlencode($whatsapp_message);
    }
    if (true):
    ?>
    <!-- Floating Support Buttons Container -->
    <div class="floating-support-container">

        <?php if ($wa_status === 'on' && !empty($whatsapp_number)): ?>
        <!-- Floating WhatsApp Support Button -->
        <a href="<?= $wa_url ?>" class="support-float whatsapp" target="_blank" title="Contact Support via WhatsApp">
            <i class="fab fa-whatsapp"></i>
        </a>
        <?php endif; ?>

        <?php if ($tg_status === 'on' && !empty($telegram_username)): ?>
        <!-- Floating Telegram Support Button -->
        <a href="https://t.me/<?= htmlspecialchars($telegram_username) ?>" class="support-float telegram" target="_blank" title="Contact Support via Telegram">
            <i class="fab fa-telegram-plane"></i>
        </a>
        <?php endif; ?>
    </div>

    <style>
    .floating-support-container {
        position: fixed;
        bottom: 30px;
        right: 30px;
        display: flex;
        flex-direction: column;
        gap: 15px;
        z-index: 9999;
    }
    .support-float {
        color: white;
        border-radius: 50px;
        text-align: center;
        font-size: 30px;
        box-shadow: 2px 2px 15px rgba(0,0,0,0.3);
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
        text-decoration: none;
    }
    .support-float.telegram {
        background-color: #0088cc;
    }
    .support-float.telegram:hover {
        transform: scale(1.1) rotate(10deg);
        background-color: #229ed9;
        box-shadow: 0 8px 24px rgba(0, 136, 204, 0.4);
        color: white;
    }
    .support-float.whatsapp {
        background-color: #25D366;
    }
    .support-float.whatsapp:hover {
        transform: scale(1.1) rotate(-10deg);
        background-color: #20ba5a;
        box-shadow: 0 8px 24px rgba(37, 211, 102, 0.4);
        color: white;
    }
    </style>
    <?php endif; ?>
    
    <?php if ($tawk_status === 'on' && !empty($tawk_embed_code)): ?>
        <?= $tawk_embed_code ?>
    <?php endif; ?>
</body>

</html>
