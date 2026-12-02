<?php
// customer/useful_links.php — 1:1 Migrated to CodeIgniter 4
$mpage = "Useful Websites";
if (file_exists(__DIR__ . '/header.php')) {
    require_once('header.php');
} elseif (file_exists(APPPATH . 'Views/customer/header.php')) {
    require_once(APPPATH . 'Views/customer/header.php');
}

// Fetch global links that are NOT disabled by this company
$globals = $db_sq->fetchAll("
    SELECT * FROM portal_links 
    WHERE company_id IS NULL 
      AND id NOT IN (SELECT link_id FROM company_disabled_links WHERE company_id = ?)
    ORDER BY id DESC
", [$company_id]);

// Fetch company custom links
$customs = $db_sq->fetchAll("
    SELECT * FROM portal_links 
    WHERE company_id = ? 
    ORDER BY id DESC
", [$company_id]);

// Merge links
$all_links = array_merge($customs, $globals);
?>

<style>
    .links-grid-container {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 24px;
        margin-top: 20px;
    }
    .portal-link-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 20px;
        padding: 24px;
        display: flex;
        align-items: center;
        gap: 20px;
        text-decoration: none;
        transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
        box-shadow: 0 10px 30px rgba(148, 163, 184, 0.05), 0 1px 3px rgba(0, 0, 0, 0.01);
        position: relative;
        overflow: hidden;
    }
    .portal-link-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        border-radius: 20px;
        padding: 1.5px;
        background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
        -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
        -webkit-mask-composite: xor;
        mask-composite: exclude;
        opacity: 0;
        transition: opacity 0.4s ease;
    }
    .portal-link-card:hover::before {
        opacity: 1;
    }
    .portal-link-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 20px 40px rgba(99, 102, 241, 0.12);
        border-color: transparent;
    }
    .portal-link-icon {
        width: 56px;
        height: 56px;
        background: #eff6ff;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        color: #3b82f6;
        flex-shrink: 0;
        transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
    }
    .portal-link-card:hover .portal-link-icon {
        background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%);
        color: #ffffff;
        transform: scale(1.05) rotate(5deg);
    }
    .portal-link-title {
        font-weight: 800;
        color: #0f172a;
        font-size: 16px;
        margin: 0;
        transition: color 0.3s ease;
    }
    .portal-link-card:hover .portal-link-title {
        color: #6366f1;
    }
    .portal-link-url {
        font-size: 12px;
        color: #64748b;
        word-break: break-all;
        margin-top: 4px;
        display: block;
    }
</style>

<main class="main-content">
    <div class="page-header">
        <h1 class="page-title">Useful Links & Websites 🔗</h1>
        <p class="page-subtitle">Quick access to local FTP servers, media streaming portals, live TV, and utility sites.</p>
    </div>

    <?php if (empty($all_links)): ?>
        <div style="background: #ffffff; border: 1px dashed #cbd5e1; padding: 50px; text-align: center; border-radius: 20px; max-width: 600px; margin: 40px auto 0 auto;">
            <i class="fas fa-link fa-3x" style="color: #94a3b8; margin-bottom: 15px;"></i>
            <h3 style="margin: 0; color: #0f172a; font-weight: 700;">No Links Available</h3>
            <p style="color: #64748b; margin-top: 8px; font-size: 14px;">There are currently no portals or links configured for display.</p>
        </div>
    <?php else: ?>
        <div class="links-grid-container">
            <?php foreach ($all_links as $link): ?>
                <a href="<?= htmlspecialchars($link['url']) ?>" target="_blank" class="portal-link-card">
                    <div class="portal-link-icon">
                        <i class="fas <?= htmlspecialchars(!empty($link['icon']) ? $link['icon'] : 'fa-globe') ?>"></i>
                    </div>
                    <div style="overflow: hidden;">
                        <h3 class="portal-link-title"><?= htmlspecialchars($link['title']) ?></h3>
                        <span class="portal-link-url"><?= htmlspecialchars(parse_url($link['url'], PHP_URL_HOST) ?: $link['url']) ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php 
if (file_exists(__DIR__ . '/footer.php')) {
    require_once('footer.php');
} elseif (file_exists(APPPATH . 'Views/customer/footer.php')) {
    require_once(APPPATH . 'Views/customer/footer.php');
}
?>
