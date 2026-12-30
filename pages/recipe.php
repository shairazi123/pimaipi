<?php
$recipe = get_recipe_by_slug($recipeSlug ?? '');
if (!$recipe) {
    http_response_code(404);
    $pageTitle = 'Resepi tidak ditemui';
    $pageDescription = 'Resepi yang anda cari mungkin telah dipindahkan atau tidak wujud.';
    $noIndex = true;
    echo '<section class="error-page"><div class="container"><div class="error-code">404</div><h1>Resepi tidak ditemui</h1><p>Mungkin pautan ini sudah lama, atau resepi tersebut telah dikemas kini. Cuba jelajah koleksi kami.</p><a class="btn btn-primary" href="' . url('semua-resepi') . '">Lihat semua resepi</a></div></section>';
    return;
}

if (empty($_SESSION['viewed_recipe'][(int) $recipe['id']])) {
    view_increment((int) $recipe['id']);
    $_SESSION['viewed_recipe'][(int) $recipe['id']] = true;
    $recipe['views'] = (int) $recipe['views'] + 1;
}

$ingredients = recipe_ingredients($recipe);
$steps = recipe_steps($recipe);
$avg = rating_avg($recipe);
$totalMinutes = recipe_total_minutes($recipe);
$tags = array_filter(array_map('trim', explode(',', (string) $recipe['tags'])));
$commentsEnabled = setting('comments_enabled', '1') === '1';
$comments = [];
if ($commentsEnabled) {
    $stmt = db()->prepare("SELECT name, comment, created_at FROM comments WHERE recipe_id = ? AND status = 'approved' ORDER BY created_at DESC LIMIT 30");
    $stmt->execute([(int) $recipe['id']]);
    $comments = $stmt->fetchAll();
}

$myRating = 0;
$stmt = db()->prepare('SELECT rating FROM ratings WHERE recipe_id = ? AND device_id = ? LIMIT 1');
$stmt->execute([(int) $recipe['id'], device_id()]);
$myRating = (int) ($stmt->fetchColumn() ?: 0);

$related = db()->prepare("SELECT r.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color, c.icon AS category_icon
                          FROM recipes r LEFT JOIN categories c ON c.id = r.category_id
                          WHERE r.status = 'published' AND r.id <> ? AND r.category_id = ?
                          ORDER BY r.published_at DESC LIMIT 3");
$related->execute([(int) $recipe['id'], (int) $recipe['category_id']]);
$relatedRecipes = $related->fetchAll();
if (count($relatedRecipes) < 3) {
    $exclude = array_merge([(int) $recipe['id']], array_map(fn ($r) => (int) $r['id'], $relatedRecipes));
    $place = implode(',', array_fill(0, count($exclude), '?'));
    $more = db()->prepare("SELECT r.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color, c.icon AS category_icon
                           FROM recipes r LEFT JOIN categories c ON c.id = r.category_id
                           WHERE r.status = 'published' AND r.id NOT IN ($place)
                           ORDER BY r.published_at DESC LIMIT ?");
    $i = 1;
    foreach ($exclude as $id) {
        $more->bindValue($i++, $id, PDO::PARAM_INT);
    }
    $more->bindValue($i, 3 - count($relatedRecipes), PDO::PARAM_INT);
    $more->execute();
    $relatedRecipes = array_merge($relatedRecipes, $more->fetchAll());
}

$pageTitle = $recipe['title'] . ' — Resepi ' . ($recipe['category_name'] ?: 'Melayu') . ' | ' . setting('site_name', 'Pimaipi Resepi');
$pageDescription = $recipe['excerpt'] ?: excerpt_text((string) $recipe['description'], 160);
$canonical = url('resepi/' . $recipe['slug']);
$ogImage = recipe_img($recipe);
$bodyClass = 'page-recipe';

$ld = build_recipe_jsonld($recipe);
$breadcrumbLd = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Utama', 'item' => url()],
        ['@type' => 'ListItem', 'position' => 2, 'name' => $recipe['category_name'] ?: 'Resepi', 'item' => url('kategori/' . ($recipe['category_slug'] ?? ''))],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $recipe['title'], 'item' => $canonical],
    ],
];
$headExtra = '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>' . "\n"
    . '<script type="application/ld+json">' . json_encode($breadcrumbLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>';

// Kempen YTJT: butang untuk pelawat Malaysia.
// Iklan Monetag ada dua suis berasingan — pautan kempen dan halaman resepi biasa.
$ytjtCampaign      = $ytjtCampaign ?? false;
$showYtjt          = $ytjtCampaign && is_malaysian_visitor();
$ytjtUrl           = setting('ytjt_url', 'https://ytjt.my');
$ytjtDelay         = max(0, (int) setting('ytjt_delay_seconds', '10'));
$ytjtAdsEnabled    = setting('ytjt_ads_enabled', '1') === '1';
$regularAdsEnabled = setting('monetag_ads_enabled', '0') === '1';

$showMonetagAds = $ytjtCampaign ? $ytjtAdsEnabled : $regularAdsEnabled;

$footerExtra = '';
if ($showMonetagAds) {
    $headExtra = '<script src="https://quge5.com/88/tag.min.js" data-zone="302536" async data-cfasync="false"></script>' . "\n" . ($headExtra ?? '');
}
?>

<article class="recipe-hero">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= url() ?>">Utama</a><span>/</span>
            <?php if (!empty($recipe['category_slug'])): ?>
                <a href="<?= url('kategori/' . $recipe['category_slug']) ?>"><?= e($recipe['category_name']) ?></a><span>/</span>
            <?php endif; ?>
            <span aria-current="page"><?= e($recipe['title']) ?></span>
        </nav>

        <header class="recipe-header">
            <span class="cat-pill" style="color: <?= e($recipe['category_color'] ?: '#C2410C') ?>"><?= e($recipe['category_icon'] ?? '🍲') ?> <?= e($recipe['category_name'] ?? 'Resepi') ?></span>
            <h1><?= e($recipe['title']) ?></h1>
            <p class="recipe-deck"><?= e($recipe['excerpt']) ?></p>

            <div class="recipe-meta-bar">
                <span><?= icon('calendar', 'icon-xs') ?> <?= e(format_date($recipe['published_at'])) ?></span>
                <span><?= icon('eye', 'icon-xs') ?> <?= number_format((int) $recipe['views']) ?> dilihat</span>
                <span><?= icon('chef', 'icon-xs') ?> <?= e($recipe['difficulty']) ?></span>
                <?php if ($avg > 0): ?>
                    <?= stars_html($avg, (int) $recipe['rating_count']) ?>
                <?php else: ?>
                    <span><?= icon('heart', 'icon-xs') ?> Belum dinilai</span>
                <?php endif; ?>
                <?php if (($recipe['source'] ?? '') === 'ai'): ?>
                    <span class="badge-ai"><?= icon('sparkles', 'icon-xs') ?> Dijana AI</span>
                <?php endif; ?>
            </div>
        </header>

        <figure class="recipe-cover">
            <img src="<?= e(recipe_img($recipe)) ?>" alt="<?= e($recipe['title']) ?>" width="1200" height="630" fetchpriority="high">
            <?php if (!empty($recipe['image_credit'])): ?>
                <figcaption class="recipe-credit">Foto: <?= e($recipe['image_credit']) ?></figcaption>
            <?php endif; ?>
        </figure>
    </div>
</article>

<div class="container recipe-layout">
    <div class="recipe-content">
        <?php if (trim((string) $recipe['description']) !== ''): ?>
            <section class="recipe-intro">
                <?php
                $paragraphs = preg_split('/\n\s*\n/', trim((string) $recipe['description'])) ?: [];
                foreach ($paragraphs as $paragraph) {
                    if (trim($paragraph) !== '') {
                        echo '<p>' . nl2br(e(trim($paragraph))) . '</p>';
                    }
                }
                ?>
            </section>
        <?php endif; ?>

        <section id="bahan" data-servings-scaler data-base-servings="<?= (int) $recipe['servings'] ?>">
            <div class="ingredients-head">
                <h2 class="recipe-section-title"><span class="num">01</span> Bahan-bahan</h2>
                <div class="servings-control" aria-label="Kawal saiz hidangan">
                    <button type="button" data-servings-minus aria-label="Kurangkan hidangan">−</button>
                    <span class="servings-value"><?= (int) $recipe['servings'] ?> orang</span>
                    <button type="button" data-servings-plus aria-label="Tambah hidangan">+</button>
                </div>
            </div>
            <ul class="ingredient-list">
                <?php foreach ($ingredients as $i => $ingredient): ?>
                    <li class="ingredient-item">
                        <label>
                            <input type="checkbox" id="bahan-<?= $i + 1 ?>">
                            <span class="ingredient-box"><?= icon('check') ?></span>
                            <span class="ingredient-text"><?= e($ingredient) ?></span>
                        </label>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="ingredient-progress">
                <span class="progress-label">0 / <?= count($ingredients) ?> bahan</span>
                <div class="progress-track" aria-hidden="true"><div class="progress-fill"></div></div>
            </div>
        </section>

        <section id="langkah">
            <h2 class="recipe-section-title"><span class="num">02</span> Cara memasak</h2>
            <ol class="steps">
                <?php foreach ($steps as $i => $step): ?>
                    <li class="step-item">
                        <span class="step-num" aria-hidden="true"><?= $i + 1 ?></span>
                        <div class="step-content">
                            <?php if ($step['title'] !== ''): ?>
                                <h3><?= e($step['title']) ?></h3>
                            <?php endif; ?>
                            <p><?= nl2br(e($step['text'])) ?></p>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>

            <?php if (trim((string) $recipe['tips']) !== ''): ?>
                <div class="tips-box">
                    <span class="tips-icon"><?= icon('leaf', 'icon-sm') ?></span>
                    <div>
                        <h3>Tip dapur Pimaipi</h3>
                        <?php foreach (preg_split('/\r\n|\r|\n/', trim((string) $recipe['tips'])) ?: [] as $tip): ?>
                            <?php if (trim($tip) !== ''): ?><p><?= e(trim($tip)) ?></p><?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <?php if ($tags): ?>
            <div class="recipe-tags">
                <?php foreach ($tags as $tag): ?>
                    <a class="tag" href="<?= url('cari?q=' . urlencode($tag)) ?>"># <?= e($tag) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <section class="rating-panel" aria-label="Penilaian resepi">
            <div class="rating-summary">
                <span class="rating-score" id="avgScore"><?= $avg > 0 ? e(number_format($avg, 1)) : '—' ?></span>
                <div>
                    <?= stars_html($avg) ?>
                    <small class="rating-count-label" id="ratingCount"><?= (int) $recipe['rating_count'] > 0 ? (int) $recipe['rating_count'] . ' penilaian' : 'Jadi yang pertama menilai' ?></small>
                </div>
            </div>
            <div>
                <div class="rating-input" role="radiogroup" aria-label="Beri penilaian" data-recipe-id="<?= (int) $recipe['id'] ?>" data-csrf="<?= e(csrf_token()) ?>" data-endpoint="<?= url('api/rate.php') ?>" data-my-rating="<?= $myRating ?>">
                    <?php for ($s = 1; $s <= 5; $s++): ?>
                        <button type="button" class="rating-star<?= $myRating >= $s ? ' is-on' : '' ?>" data-value="<?= $s ?>" role="radio" aria-checked="<?= $myRating === $s ? 'true' : 'false' ?>" aria-label="<?= $s ?> bintang">★</button>
                    <?php endfor; ?>
                </div>
                <p class="rating-hint"><?= $myRating > 0 ? 'Anda beri ' . $myRating . ' bintang. Klik untuk ubah.' : 'Klik bintang untuk menilai resepi ini.' ?></p>
            </div>
        </section>

        <?php if ($commentsEnabled): ?>
            <section class="comments" id="ulasan">
                <div class="section-head" style="margin-bottom:0">
                    <div>
                        <h2 class="recipe-section-title" style="margin-bottom:2px"><span class="num">03</span> Ulasan pembaca</h2>
                        <p style="color:var(--muted);font-size:13px"><?= count($comments) ?> ulasan diluluskan</p>
                    </div>
                </div>

                <?php if ($comments): ?>
                    <div class="comment-list">
                        <?php foreach ($comments as $comment): ?>
                            <article class="comment">
                                <span class="comment-avatar"><?= e(mb_substr(trim($comment['name']), 0, 1)) ?></span>
                                <div>
                                    <div class="comment-head">
                                        <strong><?= e($comment['name']) ?></strong>
                                        <span><?= e(time_ago($comment['created_at'])) ?></span>
                                    </div>
                                    <p><?= nl2br(e($comment['comment'])) ?></p>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="color:var(--muted);font-size:14px;margin-top:14px">Belum ada ulasan. Jadi yang pertama berkongsi pengalaman anda!</p>
                <?php endif; ?>

                <form class="comment-form" action="<?= url('api/comment.php') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="recipe_id" value="<?= (int) $recipe['id'] ?>">
                    <input type="text" name="website" value="" style="display:none" tabindex="-1" autocomplete="off" aria-hidden="true">
                    <h3>Tinggalkan ulasan</h3>
                    <p>Ulasan akan disemak sebelum diterbitkan. Tiada spam, janji.</p>
                    <div class="form-stack">
                        <div class="form-row">
                            <div class="field">
                                <label for="commentName">Nama</label>
                                <input type="text" id="commentName" name="name" required maxlength="80" placeholder="Nama anda">
                            </div>
                            <div class="field">
                                <label for="commentEmail">E-mel <span class="hint">(tidak dipaparkan)</span></label>
                                <input type="email" id="commentEmail" name="email" maxlength="150" placeholder="nama@email.com">
                            </div>
                        </div>
                        <div class="field">
                            <label for="commentText">Ulasan</label>
                            <textarea id="commentText" name="comment" required maxlength="1200" placeholder="Macam mana hasilnya? Ada tip tambahan?"></textarea>
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary"><?= icon('send', 'icon-sm') ?> Hantar ulasan</button>
                        </div>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    </div>

    <aside class="recipe-sidebar">
        <div class="sidebar-card">
            <h3>Ringkasan resepi</h3>
            <div class="fact-row">
                <span class="fact-label"><?= icon('clock', 'icon-sm') ?> Penyediaan</span>
                <span class="fact-value"><?= e(format_minutes((int) $recipe['prep_minutes'])) ?></span>
            </div>
            <div class="fact-row">
                <span class="fact-label"><?= icon('utensils', 'icon-sm') ?> Memasak</span>
                <span class="fact-value"><?= e(format_minutes((int) $recipe['cook_minutes'])) ?></span>
            </div>
            <div class="fact-row">
                <span class="fact-label"><?= icon('clock', 'icon-sm') ?> Jumlah</span>
                <span class="fact-value"><?= e(format_minutes($totalMinutes)) ?></span>
            </div>
            <div class="fact-row">
                <span class="fact-label"><?= icon('users', 'icon-sm') ?> Hidangan</span>
                <span class="fact-value"><?= (int) $recipe['servings'] ?> orang</span>
            </div>
            <div class="fact-row">
                <span class="fact-label"><?= icon('chef', 'icon-sm') ?> Kesukaran</span>
                <span class="fact-value"><?= e($recipe['difficulty']) ?></span>
            </div>
            <?php if (!empty($recipe['calories'])): ?>
                <div class="fact-row">
                    <span class="fact-label"><?= icon('leaf', 'icon-sm') ?> Kalori</span>
                    <span class="fact-value">± <?= (int) $recipe['calories'] ?> kcal</span>
                </div>
            <?php endif; ?>

            <div class="sidebar-actions">
                <button type="button" class="btn btn-ghost" onclick="window.print()"><?= icon('print', 'icon-sm') ?> Cetak resepi</button>
                <button type="button" class="btn btn-ghost" data-copy aria-label="Salin pautan resepi"><?= icon('link', 'icon-sm') ?> <span class="copy-label">Salin pautan</span></button>
            </div>

            <div class="share-row">
                <a href="https://wa.me/?text=<?= urlencode($recipe['title'] . ' — ' . $canonical) ?>" target="_blank" rel="noopener" aria-label="Kongsi di WhatsApp"><?= icon('whatsapp', 'icon-sm') ?></a>
                <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($canonical) ?>" target="_blank" rel="noopener" aria-label="Kongsi di Facebook"><?= icon('facebook', 'icon-sm') ?></a>
                <a href="mailto:?subject=<?= rawurlencode($recipe['title']) ?>&body=<?= rawurlencode($recipe['title'] . ' — ' . $canonical) ?>" aria-label="Kongsi melalui e-mel"><?= icon('mail', 'icon-sm') ?></a>
            </div>

            <?php if (($recipe['source'] ?? '') === 'ai'): ?>
                <div class="ai-note">
                    <?= icon('sparkles', 'icon-sm') ?>
                    <span>Resepi ini dijana dengan bantuan AI<?= !empty($recipe['ai_model']) ? ' (' . e($recipe['ai_model']) . ')' : '' ?> dan disemak oleh editor Pimaipi sebelum diterbitkan.</span>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($recipe['video_url'])): ?>
            <div class="sidebar-card">
                <h3>Video</h3>
                <a class="btn btn-dark btn-block" href="<?= e($recipe['video_url']) ?>" target="_blank" rel="noopener"><?= icon('youtube', 'icon-sm') ?> Tonton video</a>
            </div>
        <?php endif; ?>
    </aside>
</div>

<?php if ($relatedRecipes): ?>
    <section class="section section--paper">
        <div class="container">
            <div class="section-head">
                <div>
                    <p class="eyebrow">Lagi untuk dicuba</p>
                    <h2>Resepi berkaitan</h2>
                </div>
                <a class="section-link" href="<?= url('kategori/' . ($recipe['category_slug'] ?? '')) ?>">Kategori <?= e($recipe['category_name'] ?? '') ?> <?= icon('arrow', 'icon-sm') ?></a>
            </div>
            <div class="recipe-grid">
                <?php foreach ($relatedRecipes as $cardRecipe): ?>
                    <?php include APP_ROOT . '/includes/recipe-card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Versi cetak: hanya bahagian ini dipaparkan apabila pengguna klik "Cetak resepi". -->
<section class="print-recipe" aria-hidden="true">
    <p class="print-brand">Pimaipi Resepi · pimaipi.my</p>
    <h1><?= e($recipe['title']) ?></h1>
    <?php if (trim((string) $recipe['excerpt']) !== ''): ?>
        <p class="print-deck"><?= e($recipe['excerpt']) ?></p>
    <?php endif; ?>

    <p class="print-meta">
        <span>Penyediaan: <?= e(format_minutes((int) $recipe['prep_minutes'])) ?></span>
        <span>Memasak: <?= e(format_minutes((int) $recipe['cook_minutes'])) ?></span>
        <span>Jumlah: <?= e(format_minutes($totalMinutes)) ?></span>
        <span>Hidangan: <?= (int) $recipe['servings'] ?> orang</span>
        <span>Kesukaran: <?= e($recipe['difficulty']) ?></span>
        <?php if (!empty($recipe['calories'])): ?>
            <span>Kalori: ±<?= (int) $recipe['calories'] ?> kcal</span>
        <?php endif; ?>
    </p>

    <section class="print-block">
        <h2>Bahan-bahan</h2>
        <ul class="print-ingredients">
            <?php foreach ($ingredients as $ingredient): ?>
                <li><?= e($ingredient) ?></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="print-block">
        <h2>Cara memasak</h2>
        <ol class="print-steps">
            <?php foreach ($steps as $step): ?>
                <li>
                    <?php if ($step['title'] !== ''): ?><h3><?= e($step['title']) ?></h3><?php endif; ?>
                    <p><?= nl2br(e($step['text'])) ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </section>

    <?php if (trim((string) $recipe['tips']) !== ''): ?>
        <section class="print-tips">
            <h2>Tip dapur</h2>
            <?php foreach (preg_split('/\r\n|\r|\n/', trim((string) $recipe['tips'])) ?: [] as $tip): ?>
                <?php if (trim($tip) !== ''): ?><p><?= e(trim($tip)) ?></p><?php endif; ?>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <p class="print-foot">Sumber: <?= e($canonical) ?> · Dicetak daripada <?= e(setting('site_name', 'Pimaipi Resepi')) ?></p>
</section>

<?php if ($showYtjt): ?>
    <a class="ytjt-fab<?= $ytjtDelay > 0 ? ' is-delayed' : '' ?>" href="<?= e($ytjtUrl) ?>" target="_blank" rel="noopener sponsored"<?= $ytjtDelay > 0 ? ' data-ytjt-delay="' . (int) $ytjtDelay . '" aria-disabled="true"' : '' ?> aria-label="Buka YTJT — Yang Tahu Je Tahu di tab baharu<?= $ytjtDelay > 0 ? ' (aktif selepas ' . (int) $ytjtDelay . ' saat)' : '' ?>">
        <span class="ytjt-fab-badge" aria-hidden="true">🤫</span>
        <span class="ytjt-fab-copy">
            <strong>YTJT</strong>
            <small>Yang Tahu Je Tahu</small>
        </span>
        <?= icon('arrow', 'icon-sm') ?>
    </a>
<?php endif; ?>
