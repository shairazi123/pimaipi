<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

header('Content-Type: application/xml; charset=utf-8');
header('Cache-Control: public, max-age=3600');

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