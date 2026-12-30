<?php
$q = trim((string) ($_GET['q'] ?? ''));
$q = mb_substr($q, 0, 80);
$perPage = 9;
$page = max(1, (int) ($_GET['page'] ?? 1));
$recipes = [];
$total = 0;
$categories = get_categories();

if ($q !== '' && mb_strlen($q) >= 2) {
    $like = '%' . addcslashes($q, '%_\\') . '%';
    $where = "r.status = 'published' AND (r.title LIKE ? OR r.excerpt LIKE ? OR r.description LIKE ? OR r.ingredients LIKE ? OR r.tags LIKE ? OR c.name LIKE ?)";
    $params = [$like, $like, $like, $like, $like, $like];

    $countStmt = db()->prepare("SELECT COUNT(*) FROM recipes r LEFT JOIN categories c ON c.id = r.category_id WHERE $where");
    $countStmt->execute($params);
    $total = (int) $countStmt->fetchColumn();
    $totalPages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $stmt = db()->prepare("SELECT r.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color, c.icon AS category_icon
                           FROM recipes r LEFT JOIN categories c ON c.id = r.category_id
                           WHERE $where ORDER BY r.published_at DESC LIMIT ? OFFSET ?");
    $i = 1;
    foreach ($params as $param) {
        $stmt->bindValue($i++, $param, PDO::PARAM_STR);
    }
    $stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
    $stmt->bindValue($i, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $recipes = $stmt->fetchAll();
}

$pageTitle = $q !== '' ? 'Carian: ' . $q : 'Cari Resepi';
$pageDescription = 'Cari resepi Melayu mengikut nama, bahan atau kategori di Pimaipi Resepi.';
$paginationBase = url('cari') . '?q=' . urlencode($q);
$popularTags = [];
foreach (db()->query("SELECT tags FROM recipes WHERE status = 'published' LIMIT 30") as $row) {
    foreach (array_filter(array_map('trim', explode(',', (string) $row['tags']))) as $tag) {
        $popularTags[$tag] = true;
    }
}
$popularTags = array_slice(array_keys($popularTags), 0, 12);
?>

<section class="page-head">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= url() ?>">Utama</a><span>/</span>
            <span aria-current="page">Cari</span>
        </nav>
        <div class="page-head-inner" style="align-items:flex-end">
            <div style="flex:1">
                <h1><?= $q !== '' ? 'Hasil untuk “' . e($q) . '”' : 'Cari resepi' ?></h1>
                <p><?= $q !== '' ? 'Cari dalam nama, bahan, penerangan dan tag resepi.' : 'Taip nama hidangan, bahan atau kata kunci — contohnya “nasi lemak” atau “pandan”.' ?></p>
            </div>
            <?php if ($q !== ''): ?>
                <div class="page-head-aside"><strong><?= $total ?></strong> hasil ditemui</div>
            <?php endif; ?>
        </div>

        <form action="<?= url('cari') ?>" method="get" class="search-form" style="max-width:720px;margin-top:22px" role="search">
            <span class="search-icon"><?= icon('search') ?></span>
            <label class="sr-only" for="pageSearch">Cari resepi</label>
            <input type="search" id="pageSearch" name="q" value="<?= e($q) ?>" placeholder="Cari resepi, bahan atau tag…" autocomplete="off">
            <button type="submit" class="btn btn-primary">Cari</button>
        </form>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if ($q !== '' && mb_strlen($q) < 2): ?>
            <div class="empty-state">
                <div class="empty-icon">🔍</div>
                <h2>Taip sekurang-kurangnya 2 aksara</h2>
                <p>Cuba kata kunci yang lebih spesifik seperti “rendang”, “laksa” atau “kuih”.</p>
            </div>
        <?php elseif ($q !== '' && $recipes): ?>
            <div class="recipe-grid">
                <?php foreach ($recipes as $cardRecipe): ?>
                    <?php include APP_ROOT . '/includes/recipe-card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?= pagination($total, $perPage, $page, $paginationBase) ?>
        <?php elseif ($q !== ''): ?>
            <div class="empty-state">
                <div class="empty-icon">🍽️</div>
                <h2>Tiada resepi untuk “<?= e($q) ?>”</h2>
                <p>Cuba ejaan lain, kata kunci yang lebih ringkas, atau pilih kategori di bawah.</p>
                <div class="tag-cloud" style="justify-content:center">
                    <?php foreach ($categories as $cat): ?>
                        <a class="tag" href="<?= url('kategori/' . $cat['slug']) ?>"><?= e($cat['icon']) ?> <?= e($cat['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="section-head">
                <div>
                    <p class="eyebrow">Mula dari sini</p>
                    <h2>Kata kunci popular</h2>
                </div>
            </div>
            <div class="tag-cloud">
                <?php foreach ($popularTags as $tag): ?>
                    <a class="tag" href="<?= url('cari?q=' . urlencode($tag)) ?>"># <?= e($tag) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="category-grid" style="margin-top:34px;grid-template-columns:repeat(3,minmax(0,1fr))">
                <?php foreach ($categories as $cat): ?>
                    <?php $color = category_color($cat); ?>
                    <a class="category-card" href="<?= url('kategori/' . $cat['slug']) ?>" style="--cat: <?= e($color) ?>; --cat-soft: <?= e($color) ?>1F">
                        <span class="cat-icon"><?= e($cat['icon']) ?></span>
                        <h3><?= e($cat['name']) ?></h3>
                        <small><?= (int) $cat['recipe_count'] ?> resepi</small>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>
