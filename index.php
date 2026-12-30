<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';

// Benarkan pautan kempen gaya "/resepi/slug&id=ytjt" (tanpa tanda soal).
if (!str_contains($requestUri, '?') && preg_match('/&id=ytjt(?:&|$)/i', $requestUri)) {
    $ampPos     = (int) strpos($requestUri, '&');
    $requestUri = substr($requestUri, 0, $ampPos) . '?' . substr($requestUri, $ampPos + 1);
    $_SERVER['REQUEST_URI'] = $requestUri;
}

$campaignQuery = [];
parse_str((string) (parse_url($requestUri, PHP_URL_QUERY) ?? ''), $campaignQuery);
$ytjtCampaign = ($campaignQuery['id'] ?? '') === 'ytjt';

// Jangan cache halaman kempen supaya status negara tidak bocor antara pelawat.
if ($ytjtCampaign) {
    header('Cache-Control: private, no-store, max-age=0');
    header('X-Robots-Tag: noindex, nofollow');
}

$requestPath = parse_url($requestUri, PHP_URL_PATH) ?: '/';
$basePath    = parse_url(base_url(), PHP_URL_PATH) ?: '';
if ($basePath !== '' && str_starts_with($requestPath, $basePath)) {
    $requestPath = substr($requestPath, strlen($basePath));
}
$path     = trim(urldecode($requestPath), '/');
$segments = $path === '' ? [] : explode('/', $path);

$view       = '404';
$pageTitle  = 'Halaman tidak ditemui';
$pageDescription = 'Maaf, halaman yang anda cari tidak ditemui.';
$noIndex    = false;

if ($path === '' || $path === 'index.php') {
    $view = 'home';
} elseif ($path === 'semua-resepi') {
    $view = 'recipes';
    $pageTitle = 'Semua Resepi';
    $pageDescription = 'Jelajah seluruh koleksi resepi Melayu Pimaipi — nasi, lauk, mee, sup, kuih dan minuman.';
} elseif ($path === 'rawak' || $path === 'random') {
    // Halaman resepi rawak: pautan kempen terus melompat ke satu resepi,
    // pelawat biasa melihat butang yang perlu ditekan dahulu.
    header('Cache-Control: private, no-store, max-age=0');
    $noIndex = true;
    $pageTitle = 'Resepi Rawak';
    $pageDescription = 'Tak tahu nak masak apa? Tekan butang dan biar Pimaipi pilih satu resepi Melayu secara rawak untuk anda.';
    $view = 'random';

    $goRandom = $ytjtCampaign
        || (isset($campaignQuery['go']) && is_string($campaignQuery['go']) && $campaignQuery['go'] === '1');

    if ($goRandom) {
        $randomSlug = random_recipe_slug();
        if ($randomSlug !== null) {
            redirect('resepi/' . $randomSlug . ($ytjtCampaign ? '?id=ytjt' : ''));
        }
    }
} elseif ($segments[0] === 'resepi' && !empty($segments[1]) && count($segments) === 2) {
    $view = 'recipe';
    $recipeSlug = $segments[1];
} elseif ($segments[0] === 'kategori' && !empty($segments[1]) && count($segments) === 2) {
    $view = 'category';
    $categorySlug = $segments[1];
} elseif ($path === 'cari') {
    $view = 'search';
    $pageTitle = 'Cari Resepi';
    $noIndex = true;
} elseif ($path === 'tentang') {
    $view = 'about';
    $pageTitle = 'Tentang Pimaipi Resepi';
    $pageDescription = 'Kisah di sebalik Pimaipi Resepi — dapur kecil yang berkongsi resepi Melayu setiap hari, dengan bantuan AI dan semakan manusia.';
} elseif ($path === 'hubungi') {
    $view = 'contact';
    $pageTitle = 'Hubungi Kami';
    $pageDescription = 'Ada soalan, cadangan resepi atau ingin bekerjasama? Hubungi pasukan Pimaipi Resepi.';
} elseif ($path === 'sitemap.xml') {
    header('Content-Type: application/xml; charset=utf-8');
    $rows = db()->query("SELECT slug, updated_at FROM recipes WHERE status = 'published' ORDER BY published_at DESC")->fetchAll();
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ([['', date('c')], ['semua-resepi', date('c')], ['tentang', date('c')], ['hubungi', date('c')]] as [$p, $mod]) {
        echo '  <url><loc>' . e(url($p)) . '</loc><lastmod>' . e($mod) . '</lastmod><priority>' . ($p === '' ? '1.0' : '0.6') . '</priority></url>' . "\n";
    }
    foreach (get_categories() as $cat) {
        echo '  <url><loc>' . e(url('kategori/' . $cat['slug'])) . '</loc><changefreq>weekly</changefreq><priority>0.8</priority></url>' . "\n";
    }
    foreach ($rows as $row) {
        echo '  <url><loc>' . e(url('resepi/' . $row['slug'])) . '</loc><lastmod>' . e(date('c', strtotime((string) $row['updated_at']))) . '</lastmod><changefreq>monthly</changefreq><priority>0.9</priority></url>' . "\n";
    }
    echo '</urlset>';
    exit;
} elseif ($path === 'feed.xml') {
    header('Content-Type: application/rss+xml; charset=utf-8');
    $rows = db()->query("SELECT r.*, c.name AS category_name FROM recipes r LEFT JOIN categories c ON c.id = r.category_id WHERE r.status = 'published' ORDER BY r.published_at DESC LIMIT 20")->fetchAll();
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<rss version="2.0"><channel>' . "\n";
    echo '<title>' . e(setting('site_name', 'Pimaipi Resepi')) . '</title>' . "\n";
    echo '<link>' . e(url()) . '</link>' . "\n";
    echo '<description>' . e(setting('site_description')) . '</description>' . "\n";
    echo '<language>ms-MY</language>' . "\n";
    echo '<lastBuildDate>' . e(date('r')) . '</lastBuildDate>' . "\n";
    foreach ($rows as $row) {
        echo '<item>' . "\n";
        echo '<title>' . e($row['title']) . '</title>' . "\n";
        echo '<link>' . e(url('resepi/' . $row['slug'])) . '</link>' . "\n";
        echo '<guid isPermaLink="true">' . e(url('resepi/' . $row['slug'])) . '</guid>' . "\n";
        echo '<pubDate>' . e(date('r', strtotime((string) $row['published_at']))) . '</pubDate>' . "\n";
        echo '<category>' . e($row['category_name'] ?? 'Resepi') . '</category>' . "\n";
        echo '<description>' . e($row['excerpt']) . '</description>' . "\n";
        echo '</item>' . "\n";
    }
    echo '</channel></rss>';
    exit;
}

if (PHP_SAPI !== 'cli') {
    track_visit($path ?? '', $pageTitle ?? '');
}

require_once APP_ROOT . '/includes/icons.php';

ob_start();
include APP_ROOT . '/pages/' . $view . '.php';
$content = ob_get_clean();

if ($view === '404') {
    http_response_code(404);
}

include APP_ROOT . '/includes/header.php';
echo $content;
include APP_ROOT . '/includes/footer.php';
