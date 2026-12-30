<?php
$baseSelect = "SELECT r.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color, c.icon AS category_icon
               FROM recipes r LEFT JOIN categories c ON c.id = r.category_id";
$latestAll = db()->query($baseSelect . " WHERE r.status = 'published' ORDER BY r.published_at DESC LIMIT 7")->fetchAll();
$featured = db()->query($baseSelect . " WHERE r.status = 'published' AND r.is_featured = 1 ORDER BY r.published_at DESC LIMIT 3")->fetchAll();
if (count($featured) < 3) {
    foreach ($latestAll as $candidate) {
        if (count($featured) >= 3) break;
        if (!in_array((int) $candidate['id'], array_map(fn ($f) => (int) $f['id'], $featured), true)) {
            $featured[] = $candidate;
        }
    }
}
$hero = $latestAll[0] ?? null;
$latest = array_slice($latestAll, 0, 6);
$categories = get_categories();
$totalRecipes = (int) db()->query("SELECT COUNT(*) FROM recipes WHERE status = 'published'")->fetchColumn();

$tagCounts = [];
foreach (db()->query("SELECT tags FROM recipes WHERE status = 'published'") as $row) {
    foreach (array_filter(array_map('trim', explode(',', (string) $row['tags']))) as $tag) {
        $tagCounts[$tag] = ($tagCounts[$tag] ?? 0) + 1;
    }
}
arsort($tagCounts);
$popularTags = array_slice(array_keys($tagCounts), 0, 10);

$pageTitle = setting('site_name', 'Pimaipi Resepi');
$pageDescription = setting('site_description');
$headExtra = '';
if ($hero) {
    $pageDescription = setting('site_description');
}
?>

<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <p class="eyebrow">Dapur Melayu · Segar setiap hari</p>
            <h1>Masak dengan <em>rasa rumah.</em></h1>
            <p class="hero-lead">Resepi Melayu yang diuji di dapur — daripada nasi lemak pagi Ahad hingga kuih warisan nenek. Setiap resipi ditulis dengan jelas, supaya anda berjaya kali pertama.</p>

            <form action="<?= url('cari') ?>" method="get" class="search-form search-form--hero" role="search">
                <span class="search-icon"><?= icon('search') ?></span>
                <label class="sr-only" for="heroSearch">Cari resepi</label>
                <input type="search" id="heroSearch" name="q" placeholder="Hari ini nak masak apa?" autocomplete="off">
                <button type="submit" class="btn btn-primary">Cari resepi</button>
            </form>

            <div class="hero-stats">
                <div class="hero-stat">
                    <strong><?= $totalRecipes ?>+</strong>
                    <span>Resepi diuji</span>
                </div>
                <div class="hero-stat">
                    <strong><?= count($categories) ?></strong>
                    <span>Kategori</span>
                </div>
                <div class="hero-stat">
                    <strong>Harian</strong>
                    <span>Resepi baharu</span>
                </div>
            </div>
        </div>

        <div class="hero-visual">
            <?php if ($hero): ?>
                <a class="hero-photo" href="<?= url('resepi/' . $hero['slug']) ?>" aria-label="<?= e($hero['title']) ?>">
                    <img src="<?= e(recipe_img($hero)) ?>" alt="<?= e($hero['title']) ?>" width="900" height="1100" fetchpriority="high">
                    <span class="hero-badge"><span class="dot"></span> Resepi terkini</span>
                    <div class="hero-feature">
                        <span class="cat-pill"><?= e($hero['category_icon'] ?? '🍲') ?> <?= e($hero['category_name'] ?? 'Resepi') ?></span>
                        <h2><?= e($hero['title']) ?></h2>
                        <div class="hero-feature-meta">
                            <span><?= icon('clock', 'icon-xs') ?> <?= e(format_minutes(recipe_total_minutes($hero))) ?></span>
                            <span><?= icon('users', 'icon-xs') ?> <?= (int) $hero['servings'] ?> hidangan</span>
                            <span><?= icon('chef', 'icon-xs') ?> <?= e($hero['difficulty']) ?></span>
                        </div>
                        <span class="hero-feature-link">Lihat resepi penuh <?= icon('arrow', 'icon-sm') ?></span>
                    </div>
                </a>
            <?php else: ?>
                <div class="hero-photo">
                    <img src="<?= asset('assets/img/placeholder.svg') ?>" alt="Pimaipi Resepi">
                    <span class="hero-badge"><span class="dot"></span> Dapur akan dibuka</span>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section section--tight">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Jelajah mengikut selera</p>
                <h2>Pilih kategori kegemaran</h2>
            </div>
            <a class="section-link" href="<?= url('semua-resepi') ?>">Semua resepi <?= icon('arrow', 'icon-sm') ?></a>
        </div>
        <div class="category-grid">
            <?php foreach ($categories as $cat): ?>
                <?php $color = category_color($cat); ?>
                <a class="category-card" href="<?= url('kategori/' . $cat['slug']) ?>" style="--cat: <?= e($color) ?>; --cat-soft: <?= e($color) ?>1F">
                    <span class="cat-icon"><?= e($cat['icon']) ?></span>
                    <h3><?= e($cat['name']) ?></h3>
                    <small><?= (int) $cat['recipe_count'] ?> resepi</small>
                    <span class="cat-arrow"><?= icon('arrow', 'icon-sm') ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section--paper">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Dipilih oleh editor</p>
                <h2>Resepi pilihan minggu ini</h2>
                <p>Hidangan yang kami rasa paling berbaloi untuk anda cuba dahulu.</p>
            </div>
            <a class="section-link" href="<?= url('semua-resepi') ?>">Lihat semua <?= icon('arrow', 'icon-sm') ?></a>
        </div>
        <div class="recipe-grid">
            <?php foreach ($featured as $cardRecipe): ?>
                <?php include APP_ROOT . '/includes/recipe-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Baru dari dapur</p>
                <h2>Resepi terkini</h2>
                <p>Ditulis, diuji dan dikemas kini — supaya anda sentiasa ada idea baharu.</p>
            </div>
            <a class="section-link" href="<?= url('semua-resepi') ?>">Semua resepi <?= icon('arrow', 'icon-sm') ?></a>
        </div>
        <div class="recipe-grid">
            <?php foreach ($latest as $cardRecipe): ?>
                <?php include APP_ROOT . '/includes/recipe-card.php'; ?>
            <?php endforeach; ?>
        </div>

        <?php if ($popularTags): ?>
            <div style="margin-top:38px" class="tag-cloud">
                <?php foreach ($popularTags as $tag): ?>
                    <a class="tag" href="<?= url('cari?q=' . urlencode($tag)) ?>"># <?= e($tag) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section section--paper">
    <div class="container">
        <div class="section-head">
            <div>
                <p class="eyebrow">Kenapa Pimaipi</p>
                <h2>Resepi yang boleh dipercayai</h2>
            </div>
        </div>
        <div class="values-grid">
            <div class="value-card">
                <span class="value-icon"><?= icon('utensils') ?></span>
                <h3>Diuji, bukan copy-paste</h3>
                <p>Setiap resipi disusun dengan sukatan yang jelas, masa memasak realistik dan tip yang benar-benar membantu di dapur.</p>
            </div>
            <div class="value-card">
                <span class="value-icon"><?= icon('leaf') ?></span>
                <h3>Bahan tempatan</h3>
                <p>Kami utamakan bahan yang mudah didapati di pasar dan kedai runcit Malaysia — tanpa bahan eksotik yang menyusahkan.</p>
            </div>
            <div class="value-card">
                <span class="value-icon"><?= icon('sparkles') ?></span>
                <h3>Segar setiap hari</h3>
                <p>Resepi baharu ditambah setiap pagi dengan bantuan AI, kemudian disemak oleh editor sebelum diterbitkan.</p>
            </div>
        </div>
    </div>
</section>
