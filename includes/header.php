<?php
require_once APP_ROOT . '/includes/icons.php';

$siteName = setting('site_name', 'Pimaipi Resepi');
$siteTagline = setting('site_tagline', 'Resepi Melayu autentik, segar setiap hari.');
$navCategories = get_categories();

$pageTitle = $pageTitle ?? $siteName;
$documentTitle = str_contains($pageTitle, $siteName) ? $pageTitle : $pageTitle . ' — ' . $siteName;
$pageDescription = $pageDescription ?? setting('site_description', $siteTagline);
$bodyClass = $bodyClass ?? '';
$noIndex = $noIndex ?? false;
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$canonical = $canonical ?? url(ltrim($requestPath, '/'));
$ogImage = $ogImage ?? asset('assets/img/logo.svg');

$hari = ['Ahad', 'Isnin', 'Selasa', 'Rabu', 'Khamis', 'Jumaat', 'Sabtu'];
$bulan = ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
$todayText = $hari[(int) date('w')] . ', ' . date('j') . ' ' . $bulan[(int) date('n') - 1] . ' ' . date('Y');
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php $gtmId = setting('google_tag_manager_id'); if ($gtmId !== ''): ?>
    <!-- Google Tag Manager -->
    <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','<?= e($gtmId) ?>');</script>
    <!-- End Google Tag Manager -->
    <?php endif; ?>
    <?php $gaId = setting('google_analytics_id'); if ($gaId !== ''): ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($gaId) ?>"></script>
    <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','<?= e($gaId) ?>');</script>
    <?php endif; ?>
    <?php $gsv = setting('google_site_verification'); if ($gsv !== ''): ?>
    <meta name="google-site-verification" content="<?= e($gsv) ?>">
    <?php endif; ?>
    <title><?= e($documentTitle) ?></title>
    <meta name="description" content="<?= e(excerpt_text($pageDescription, 160)) ?>">
    <link rel="canonical" href="<?= e($canonical) ?>">
    <?php if ($noIndex): ?><meta name="robots" content="noindex, follow"><?php else: ?><meta name="robots" content="index, follow, max-image-preview:large"><?php endif; ?>
    <meta name="theme-color" content="#C2410C">

    <meta property="og:type" content="website">
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e(excerpt_text($pageDescription, 200)) ?>">
    <meta property="og:url" content="<?= e($canonical) ?>">
    <meta property="og:image" content="<?= e($ogImage) ?>">
    <meta property="og:locale" content="ms_MY">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($pageTitle) ?>">
    <meta name="twitter:description" content="<?= e(excerpt_text($pageDescription, 200)) ?>">
    <meta name="twitter:image" content="<?= e($ogImage) ?>">

    <link rel="icon" type="image/svg+xml" href="<?= asset('assets/img/logo.svg') ?>">
    <link rel="apple-touch-icon" href="<?= asset('assets/img/logo.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <?= $headExtra ?? '' ?>
</head>
<body class="<?= e($bodyClass) ?>">
<?php $gtmId = setting('google_tag_manager_id'); if ($gtmId !== ''): ?>
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?= e($gtmId) ?>" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
<?php endif; ?>
<a class="skip-link" href="#main">Terus ke kandungan</a>

<div class="topbar">
    <div class="container topbar-inner">
        <p class="topbar-note"><?= icon('sparkles', 'icon-sm') ?> <span>Resepi Melayu baharu dihantar setiap hari</span></p>
        <p class="topbar-date"><?= e($todayText) ?></p>
    </div>
</div>

<header class="site-header" id="siteHeader">
    <div class="container header-inner">
        <a href="<?= url() ?>" class="brand" aria-label="<?= e($siteName) ?> — Utama">
            <img src="<?= asset('assets/img/logo.svg') ?>" alt="" width="46" height="46" class="brand-mark">
            <span class="brand-text">
                <span class="brand-name">Pimaipi</span>
                <span class="brand-sub">Resepi</span>
            </span>
        </a>

        <nav class="main-nav" aria-label="Navigasi utama">
            <a class="nav-link<?= is_current('/') ? ' is-active' : '' ?>" href="<?= url() ?>">Utama</a>
            <a class="nav-link<?= is_current('semua-resepi') ? ' is-active' : '' ?>" href="<?= url('semua-resepi') ?>">Semua Resepi</a>
            <div class="nav-dropdown">
                <button type="button" class="nav-link nav-drop-btn" aria-expanded="false" aria-haspopup="true">
                    Kategori <?= icon('chevron', 'icon-xs') ?>
                </button>
                <div class="nav-dropdown-menu">
                    <?php foreach ($navCategories as $cat): ?>
                        <a href="<?= url('kategori/' . $cat['slug']) ?>">
                            <span class="cat-emoji"><?= e($cat['icon']) ?></span>
                            <span><?= e($cat['name']) ?></span>
                            <small><?= (int) $cat['recipe_count'] ?></small>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <a class="nav-link<?= nav_active('tentang') ?>" href="<?= url('tentang') ?>">Tentang</a>
            <a class="nav-link<?= nav_active('hubungi') ?>" href="<?= url('hubungi') ?>">Hubungi</a>
        </nav>

        <div class="header-actions">
            <button type="button" class="icon-btn search-toggle" id="searchToggle" aria-label="Cari resepi" aria-expanded="false" aria-controls="searchPanel">
                <?= icon('search') ?>
            </button>
            <a href="<?= url('semua-resepi') ?>" class="header-cta">Mula masak <?= icon('arrow', 'icon-sm') ?></a>
            <button type="button" class="icon-btn menu-toggle" id="menuToggle" aria-label="Buka menu" aria-expanded="false" aria-controls="mobileNav">
                <?= icon('menu', 'menu-open-icon') ?>
                <?= icon('close', 'menu-close-icon') ?>
            </button>
        </div>
    </div>

    <div class="search-panel" id="searchPanel" hidden>
        <div class="container">
            <form action="<?= url('cari') ?>" method="get" class="search-form search-form--header" role="search">
                <label class="sr-only" for="headerSearch">Cari resepi</label>
                <span class="search-icon"><?= icon('search') ?></span>
                <input type="search" id="headerSearch" name="q" placeholder="Cari nasi lemak, rendang, kuih…" autocomplete="off">
                <button type="submit" class="btn btn-primary">Cari</button>
            </form>
            <div class="search-suggest">
                <span>Popular:</span>
                <a href="<?= url('cari?q=nasi') ?>">Nasi</a>
                <a href="<?= url('cari?q=ayam') ?>">Ayam</a>
                <a href="<?= url('cari?q=kuih') ?>">Kuih</a>
                <a href="<?= url('cari?q=laksa') ?>">Laksa</a>
            </div>
        </div>
    </div>

    <div class="mobile-nav" id="mobileNav" hidden>
        <nav aria-label="Navigasi mudah alih">
            <a href="<?= url() ?>"><?= icon('home', 'icon-sm') ?> Utama</a>
            <a href="<?= url('semua-resepi') ?>"><?= icon('book', 'icon-sm') ?> Semua Resepi</a>
            <p class="mobile-nav-label">Kategori</p>
            <?php foreach ($navCategories as $cat): ?>
                <a href="<?= url('kategori/' . $cat['slug']) ?>" class="mobile-cat"><span><?= e($cat['icon']) ?></span> <?= e($cat['name']) ?> <small><?= (int) $cat['recipe_count'] ?></small></a>
            <?php endforeach; ?>
            <p class="mobile-nav-label">Lain-lain</p>
            <a href="<?= url('tentang') ?>"><?= icon('leaf', 'icon-sm') ?> Tentang</a>
            <a href="<?= url('hubungi') ?>"><?= icon('mail', 'icon-sm') ?> Hubungi</a>
        </nav>
    </div>
</header>

<?php $flashes = get_flashes(); ?>
<?php if ($flashes): ?>
    <div class="flash-stack container" role="status" aria-live="polite">
        <?php foreach ($flashes as $flash): ?>
            <div class="flash flash--<?= e($flash['type']) ?>">
                <?= icon($flash['type'] === 'success' ? 'check' : 'alert', 'icon-sm') ?>
                <span><?= e($flash['message']) ?></span>
                <button type="button" class="flash-close" aria-label="Tutup"><?= icon('close', 'icon-xs') ?></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<main id="main">
