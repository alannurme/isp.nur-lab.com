<?php
// company/buy_services.php
$company     = $company ?? [];
$services    = $services ?? [];
$gateway_map = $gateway_map ?? [];

$page_title   = "Buy Services";
$current_page = "buy_services";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?> | Company Portal</title>
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/css/dashboard.css') : '../assets/css/dashboard.css' ?>?v=2.0">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= function_exists('base_url') ? base_url('assets/fontawesome/css/all.min.css') : '../assets/fontawesome/css/all.min.css' ?>">
    <?php if (file_exists(ROOTPATH . 'includes/favicon.php')) include ROOTPATH . 'includes/favicon.php'; ?>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #0b0f19; }
        h2, h3, h4 { font-family: 'Outfit', sans-serif; }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
            flex-wrap: wrap;
            gap: 20px;
        }

        .page-title-glow {
            background: linear-gradient(135deg, #ffffff 0%, #fbbf24 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 800;
            font-size: 28px;
            margin: 0;
            letter-spacing: -0.5px;
        }

        /* Premium 3D Grid & Cards */
        .services-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr)) !important;
            gap: 30px;
            margin-top: 20px;
            perspective: 1500px;
            width: 100% !important;
            max-width: 100% !important;
        }

        .service-card {
            background: linear-gradient(135deg, rgba(26, 36, 57, 0.45) 0%, rgba(13, 20, 38, 0.75) 100%);
            border: 1px solid rgba(255, 255, 255, 0.06);
            border-radius: 24px;
            padding: 30px;
            position: relative;
            transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.4), 
                        inset 0 1px 0 rgba(255, 255, 255, 0.1);
            transform-style: preserve-3d;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            min-height: 380px;
        }

        .service-card::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(251, 191, 36, 0.03) 0%, transparent 60%);
            pointer-events: none;
            transition: all 0.5s ease;
        }

        .service-card:hover {
            transform: translateY(-8px) rotateX(3deg) rotateY(-2deg);
            border-color: rgba(251, 191, 36, 0.25);
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.6), 
                        0 0 30px rgba(251, 191, 36, 0.1),
                        inset 0 1px 0 rgba(255, 255, 255, 0.15);
        }

        .service-card-inner {
            transform: translateZ(25px);
            cursor: pointer;
        }

        .icon-box-3d {
            width: 56px;
            height: 56px;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.05);
        }

        .service-card:hover .icon-box-3d {
            transform: scale(1.1) translateZ(10px);
            background: var(--btn-color, #fbbf24);
            color: #111827 !important;
            box-shadow: 0 10px 20px var(--btn-glow, rgba(251, 191, 36, 0.3));
            border-color: transparent;
        }

        .price-badge-3d {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.06);
            padding: 10px 18px;
            border-radius: 16px;
            display: inline-block;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.03);
            transition: all 0.3s ease;
        }

        .service-card:hover .price-badge-3d {
            transform: translateZ(15px);
            background: rgba(255, 255, 255, 0.05);
            border-color: rgba(255, 255, 255, 0.15);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.3);
        }

        .btn-buy {
            width: 100%;
            background: linear-gradient(135deg, var(--btn-color, #fbbf24) 0%, #fcd34d 100%);
            color: #111827;
            border: none;
            border-radius: 14px;
            font-weight: 800;
            font-size: 14px;
            padding: 14px;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 8px 20px rgba(251, 191, 36, 0.15);
            text-decoration: none;
            margin-top: 20px;
        }

        .service-card:hover .btn-buy {
            transform: translateY(-2px);
            box-shadow: 0 12px 25px var(--btn-glow, rgba(251, 191, 36, 0.3));
        }

        /* ── Modal ── */
        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(15,23,42,0.85);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .modal-content {
            background: linear-gradient(135deg, rgba(20, 30, 50, 0.95) 0%, rgba(10, 15, 30, 0.95) 100%);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 28px;
            padding: 35px;
            width: 100%;
            max-width: 480px;
            position: relative;
            box-shadow: 0 30px 60px rgba(0,0,0,0.6), 
                        inset 0 1px 1px rgba(255,255,255,0.1);
        }
        
        .modal-content-large {
            max-width: 750px;
            padding: 0;
            overflow: hidden;
        }

        .close-modal {
            position: absolute;
            top: 20px; right: 20px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.08);
            color: #94a3b8;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            font-size: 18px;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            z-index: 10;
        }
        .close-modal:hover { background: rgba(239, 68, 68, 0.15) !important; color: #fca5a5 !important; }

        .gateway-btn {
            display: flex;
            align-items: center;
            gap: 14px;
            width: 100%;
            padding: 14px 20px;
            background: rgba(255,255,255,0.03);
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 16px;
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            text-align: left;
            cursor: pointer;
            transition: all 0.2s;
            margin-bottom: 12px;
        }
        .gateway-btn:hover {
            background: rgba(255,255,255,0.08);
            border-color: var(--primary, #6366f1);
            transform: translateY(-2px);
        }

        /* Detail Modal layout */
        .detail-row-cols {
            display: grid;
            grid-template-columns: 1fr 1.2fr;
            width: 100%;
        }

        .detail-left-pane {
            background: linear-gradient(135deg, rgba(20, 30, 50, 0.95) 0%, rgba(10, 15, 30, 0.95) 100%);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px;
            border-right: 1px solid rgba(255,255,255,0.05);
            text-align: center;
            position: relative;
        }

        .detail-right-pane {
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
    </style>
</head>
<body>
    <!-- Sidebar Navigation -->
    <?php if (file_exists(APPPATH . 'Views/company/includes/sidebar.php')) include APPPATH . 'Views/company/includes/sidebar.php'; ?>

    <!-- Main Dashboard Content -->
    <main class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <div>
                <h2 class="page-title-glow"><i class="fas fa-shopping-bag" style="margin-right:10px; color:#fbbf24;-webkit-text-fill-color:#fbbf24;"></i>Buy Specialized Services</h2>
                <p style="color:#64748b;font-size:14px;margin:4px 0 0 0;">Request and instantly pay for expert specialized configuration, setup, and premium addons.</p>
            </div>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="alert-success" style="background:rgba(16,185,129,0.15); color:#34d399; border-color:rgba(16,185,129,0.25); padding:12px 18px; border-radius:12px; margin-bottom:20px; display:flex; align-items:center; gap:10px;">
                <i class="fas fa-check-circle"></i>
                <span><?= htmlspecialchars($_GET['success']) ?></span>
            </div>
        <?php endif; ?>

        <!-- Services Grid -->
        <div class="services-grid">
            <?php foreach ($services as $svc): 
                $btn_color = $svc['button_color'] ?: '#fbbf24';
                $glow_color = $btn_color . '44';
            ?>
                <div class="service-card" style="--btn-color: <?= $btn_color ?>; --btn-glow: <?= $glow_color ?>;" data-service-id="<?= $svc['id'] ?>">
                    <div class="service-card-inner" onclick='openProductDetail(<?= htmlspecialchars(json_encode($svc)) ?>, "<?= htmlspecialchars($svc['icon']) ?>")'>
                        <div style="display: flex; align-items: center; gap: 16px; margin-bottom: 22px;">
                            <div class="icon-box-3d" style="color: <?= $btn_color ?>; border-color: <?= $btn_color ?>44; background: <?= $btn_color ?>15;">
                                <i class="fas <?= htmlspecialchars($svc['icon']) ?>"></i>
                            </div>
                            <div>
                                <h4 style="color: white; font-size: 17px; font-weight: 800; margin: 0; letter-spacing: -0.3px;"><?= htmlspecialchars($svc['title']) ?></h4>
                                <span style="font-size: 9.5px; color: <?= $btn_color ?>; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;"><?= htmlspecialchars($svc['tagline']) ?></span>
                            </div>
                        </div>

                        <div style="margin-bottom: 20px;">
                            <div class="price-badge-3d">
                                <span style="font-size: 22px; font-weight: 800; color: #ff8a65;">৳<?= number_format($svc['price']) ?></span>
                                <span style="font-size: 11px; color: #94a3b8; font-weight: 500;">/ <?= htmlspecialchars($svc['period']) ?></span>
                            </div>
                        </div>

                        <div style="font-size: 13.5px; color: #cbd5e1; line-height: 1.6; border-top: 1px solid rgba(255,255,255,0.06); padding-top: 16px; display: flex; flex-direction: column; gap: 8px;">
                            <?php 
                            $fs = explode("\n", $svc['features']);
                            foreach (array_slice($fs, 0, 4) as $f) {
                                echo '<div style="display: flex; align-items: center; gap: 8px;"><i class="fas fa-check" style="color: #10b981; font-size: 11px;"></i> <span>' . htmlspecialchars(trim($f)) . '</span></div>';
                            }
                            if (count($fs) > 4) echo '<div style="color: #64748b; font-size: 11px; padding-left: 19px; font-weight: 600;">+ ' . (count($fs) - 4) . ' more features</div>';
                            ?>
                        </div>
                    </div>

                    <div>
                        <button class="btn-buy" onclick="openGatewayModal(<?= $svc['id'] ?>, '<?= htmlspecialchars($svc['title']) ?>')">
                            <i class="fas fa-bolt"></i> Order & Pay Now
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <!-- Gateway Selector Modal -->
    <div id="gatewayModal" class="modal">
        <div class="modal-content">
            <button class="close-modal" onclick="closeGatewayModal()">&times;</button>
            <h3 style="font-size:19px; font-weight:800; color:#fff; margin:0 0 8px 0;">Select Payment Gateway</h3>
            <p id="modal_service_name" style="color:#94a3b8; font-size:13px; margin:0 0 25px 0; font-weight:600;"></p>
            
            <div id="gateways_list">
                <!-- UddoktaPay -->
                <?php if (($gateway_map['uddoktapay_status'] ?? 'enabled') === 'enabled'): ?>
                    <button class="gateway-btn" onclick="startPayment('uddoktapay')">
                        <i class="fas fa-wallet" style="color:#10b981; font-size:18px;"></i>
                        <span>bKash / Nagad / Rocket (UddoktaPay)</span>
                    </button>
                <?php endif; ?>

                <!-- Paystation -->
                <?php if (($gateway_map['paystation_status'] ?? '') === 'enabled'): ?>
                    <button class="gateway-btn" onclick="startPayment('paystation')">
                        <i class="fas fa-wallet" style="color:#9333ea; font-size:18px;"></i>
                        <span>Paystation Wallet</span>
                    </button>
                <?php endif; ?>

                <!-- PipraPay (pay.nur-lab.com) -->
                <?php if (($gateway_map['piprapay_status'] ?? '') === 'enabled'): ?>
                    <button class="gateway-btn" onclick="startPayment('piprapay')">
                        <i class="fas fa-wallet" style="color:#5f38f9; font-size:18px;"></i>
                        <span>PipraPay (pay.nur-lab.com)</span>
                    </button>
                <?php endif; ?>

                <!-- AamarPay -->
                <?php if (($gateway_map['aamarpay_status'] ?? '') === 'enabled'): ?>
                    <button class="gateway-btn" onclick="startPayment('aamarpay')">
                        <i class="fas fa-credit-card" style="color:#ff9900; font-size:18px;"></i>
                        <span>AamarPay Card / Mobile</span>
                    </button>
                <?php endif; ?>

                <!-- EPS -->
                <?php if (($gateway_map['eps_status'] ?? '') === 'enabled'): ?>
                    <button class="gateway-btn" onclick="startPayment('eps')">
                        <i class="fas fa-university" style="color:#60a5fa; font-size:18px;"></i>
                        <span>EPS (Easy Payment System)</span>
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Product Detail Modal -->
    <div id="productDetailModal" class="modal">
        <div class="modal-content modal-content-large">
            <button class="close-modal" onclick="closeProductModal()">&times;</button>
            
            <div class="detail-row-cols">
                <!-- Left Visual Pane -->
                <div class="detail-left-pane">
                    <div style="position: absolute; top: 20px; left: 20px; background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(255, 255, 255, 0.1); color: #cbd5e1; padding: 4px 12px; border-radius: 50px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;" id="detailPeriod">ONE TIME</div>
                    <i id="detailIcon" class="fas fa-wifi" style="font-size: 80px; color: #fbbf24; filter: drop-shadow(0 0 20px rgba(251,191,36,0.4)); margin-bottom: 30px;"></i>
                    <div style="font-size: 11px; color: #64748b; text-transform: uppercase; font-weight: 600;">Price</div>
                    <div style="font-size: 32px; font-weight: 800; color: #ff8a65; margin-bottom: 5px;" id="detailPrice">৳3,000</div>
                    <div style="font-size: 12px; color: #fbbf24; font-weight: 600;" id="detailTagline">REMOTE SERVICE</div>
                </div>

                <!-- Right Detail Pane -->
                <div class="detail-right-pane">
                    <div>
                        <div style="font-size: 10px; font-weight: 700; color: #fbbf24; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 8px;">ISP Setup & Support</div>
                        <h2 style="font-family: 'Outfit', sans-serif; font-size: 24px; font-weight: 800; color: white; margin-bottom: 15px;" id="detailTitle">Service Title</h2>
                        <div style="max-height: 220px; overflow-y: auto; margin-bottom: 25px; padding-right: 5px;">
                            <ul id="detailFeaturesList" style="list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 10px; text-align: left; color: #cbd5e1; font-size: 13.5px;">
                            </ul>
                        </div>
                    </div>

                    <button id="detailOrderBtn" class="btn-buy" style="margin:0;">
                        <i class="fas fa-bolt"></i> Order & Pay Now
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let selectedServiceId = null;

        function openGatewayModal(serviceId, serviceTitle) {
            selectedServiceId = serviceId;
            document.getElementById('modal_service_name').innerText = "Order: " + serviceTitle;
            document.getElementById('gatewayModal').style.display = 'flex';
        }

        function closeGatewayModal() {
            document.getElementById('gatewayModal').style.display = 'none';
        }

        function startPayment(gateway) {
            if (!selectedServiceId) return;
            const baseUrl = '<?= function_exists("base_url") ? base_url("company/automated_payment_process") : "automated_payment_process.php" ?>';
            window.location.href = baseUrl + "?type=landing_service&service_id=" + selectedServiceId + "&gateway=" + gateway;
        }

        function openProductDetail(service, iconClass) {
            document.getElementById('detailTitle').innerText = service.title;
            document.getElementById('detailTagline').innerText = service.tagline;
            document.getElementById('detailPeriod').innerText = service.period;
            document.getElementById('detailPrice').innerText = '৳' + Number(service.price).toLocaleString();
            
            // Icon Class
            const detailIcon = document.getElementById('detailIcon');
            detailIcon.className = 'fas ' + iconClass;
            
            // Features
            const list = document.getElementById('detailFeaturesList');
            list.innerHTML = '';
            const fs = service.features.split('\n');
            fs.forEach(f => {
                if(f.trim()) {
                    list.innerHTML += `<li><i class="fas fa-check-circle" style="color: #10b981; margin-right: 8px;"></i> ${escapeHTML(f.trim())}</li>`;
                }
            });
            
            // Apply Button Colors dynamically
            const btnColor = service.button_color || '#fbbf24';
            detailIcon.style.color = btnColor;
            detailIcon.style.filter = `drop-shadow(0 0 20px ${btnColor}44)`;
            document.getElementById('detailTagline').style.color = btnColor;
            
            const orderBtn = document.getElementById('detailOrderBtn');
            orderBtn.style.background = `linear-gradient(135deg, ${btnColor} 0%, #fcd34d 100%)`;
            orderBtn.onclick = () => {
                closeProductModal();
                openGatewayModal(service.id, service.title);
            };

            document.getElementById('productDetailModal').style.display = 'flex';
        }

        function closeProductModal() {
            document.getElementById('productDetailModal').style.display = 'none';
        }

        function escapeHTML(str) {
            return str.replace(/[&<>'"]/g, 
                tag => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[tag] || tag)
            );
        }

        window.onclick = function(event) {
            let gatewayModal = document.getElementById('gatewayModal');
            let detailModal = document.getElementById('productDetailModal');
            if (event.target == gatewayModal) {
                closeGatewayModal();
            } else if (event.target == detailModal) {
                closeProductModal();
            }
        }

        // Store all service data in JS for auto-open
        const allServicesData = <?= json_encode(array_values($services)) ?>;

        document.addEventListener('DOMContentLoaded', function() {
            const params = new URLSearchParams(window.location.search);
            const serviceId = parseInt(params.get('service_id'));
            const autoOrder = params.get('auto_order') === '1';

            if (serviceId && autoOrder) {
                const svc = allServicesData.find(s => parseInt(s.id) === serviceId);
                if (svc) {
                    const card = document.querySelector('[data-service-id="' + serviceId + '"]');
                    if (card) card.scrollIntoView({ behavior: 'smooth', block: 'center' });

                    setTimeout(() => {
                        openProductDetail(svc, svc.icon || 'fa-cogs');
                    }, 600);
                }
            }
        });
    </script>
</body>
</html>