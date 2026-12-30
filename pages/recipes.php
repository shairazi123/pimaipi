<?php
$perPage = 9;
$page = max(1, (int) ($_GET['page'] ?? 1));
$categorySlug = trim((string) ($_GET['kategori'] ?? ''));
$difficulty = trim((string) ($_GET['kesukaran'] ?? ''));
$sort = trim((string) ($_GET['susun'] ?? 'terbaru'));
$categories = get_categories();

$activeCategory = null;
if ($categorySlug !== '') {
    foreach ($categories as $cat) {
        if ($cat['slug'] === $categorySlug) {
            $activeCategory = $cat;
            break;
        }
    }
}

$where = ["r.status = 'published'"];
$params = [];
if ($activeCategory) {
    $where[] = 'r.category_id = ?';
    $params[] = (int) $activeCategory['id'];
}
if (in_array($difficulty, ['Mudah', 'Sederhana', 'Sukar'], true)) {
    $where[] = 'r.difficulty = ?';
    $params[] = $difficulty;
} else {
    $difficulty = '';
}
$order = match ($sort) {
    'popular' => 'r.views DESC, r.published_at DESC',
    'penilaian' => '(r.rating_sum / GREATEST(r.rating_count, 1)) DESC, r.rating_count DESC',
    default => 'r.published_at DESC',
};
if (!in_array($sort, ['popular', 'penilaian'], true)) {
    $sort = 'terbaru';
}

$baseFrom = "FROM recipes r LEFT JOIN categories c ON c.id = r.category_id WHERE " . implode(' AND ', $where);
$countStmt = db()->prepare("SELECT COUNT(*) $baseFrom");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare("SELECT r.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color, c.icon AS category_icon
                       $baseFrom ORDER BY $order LIMIT ? OFFSET ?");
$i = 1;
foreach ($params as $param) {
    $stmt->bindValue($i++, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i, $offset, PDO::PARAM_INT);
$stmt->execute();
$recipes = $stmt->fetchAll();

$filterUrl = function (array $overrides = []) use ($activeCategory, $difficulty, $sort): string {
    $query = array_filter([
        'kategori' => $overrides['kategori'] ?? ($activeCategory['slug'] ?? ''),
        'kesukaran' => $overrides['kesukaran'] ?? $difficulty,
        'susun' => $overrides['susun'] ?? $sort,
    ], fn ($v) => $v !== '');
    return url('semua-resepi') . ($query ? '?' . http_build_query($query) : '');
};
$paginationBase = $filterUrl(['susun' => $sort]);

if ($activeCategory) {
    $pageTitle = 'Resepi ' . $activeCategory['name'];
    $pageDescription = 'Koleksi resepi ' . $activeCategory['name'] . ' Pimaipi.';
}
?>

<section class="page-head">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= url() ?>">Utama</a><span>/</span>
            <span aria-current="page"><?= $activeCategory ? e($activeCategory['name']) : 'Semua Resepi' ?></span>
        </nav>
        <div class="page-head-inner">
            <div>
                <h1><?= $activeCategory ? e($activeCategory['icon'] . ' ' . $activeCategory['name']) : 'Semua resepi' ?></h1>
                <p><?= $activeCategory ? e($activeCategory['description']) : 'Setiap resepi di sini ditulis dengan sukatan yang jelas dan langkah yang mudah diikuti. Pilih satu, dan mula memasak.' ?></p>
            </div>
            <div class="page-head-aside">
                <strong><?= $total ?></strong>
                resepi ditemui
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="filter-bar">
            <a class="filter-pill<?= !$activeCategory ? ' is-active' : '' ?>" href="<?= $filterUrl(['kategori' => '']) ?>">Semua</a>
            <?php foreach ($categories as $cat): ?>
                <a class="filter-pill<?= $activeCategory && $activeCategory['id'] === $cat['id'] ? ' is-active' : '' ?>" href="<?= $filterUrl(['kategori' => $cat['slug']]) ?>">
                    <?= e($cat['icon']) ?> <?= e($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="get" action="<?= url('semua-resepi') ?>" class="filter-bar" style="justify-content:flex-end;padding-top:14px">
            <?php if ($activeCategory): ?><input type="hidden" name="kategori" value="<?= e($activeCategory['slug']) ?>"><?php endif; ?>
            <label class="sr-only" for="filterDifficulty">Tapis kesukaran</label>
            <select id="filterDifficulty" name="kesukaran" class="filter-pill" onchange="this.form.submit()" style="padding-right:30px">
                <option value="">Semua kesukaran</option>
                <?php foreach (['Mudah', 'Sederhana', 'Sukar'] as $opt): ?>
                    <option value="<?= $opt ?>" <?= $difficulty === $opt ? 'selected' : '' ?>><?= $opt ?></option>
                <?php endforeach; ?>
            </select>
            <label class="sr-only" for="filterSort">Susun</label>
            <select id="filterSort" name="susun" class="filter-pill" onchange="this.form.submit()" style="padding-right:30px">
                <option value="terbaru" <?= $sort === 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
                <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Paling dilihat</option>
                <option value="penilaian" <?= $sort === 'penilaian' ? 'selected' : '' ?>>Penilaian tertinggi</option>
            </select>
            <noscript><button type="submit" class="btn btn-primary btn-sm">Tapis</button></noscript>
        </form>

        <?php if ($recipes): ?>
            <div class="recipe-grid" style="margin-top:26px">
                <?php foreach ($recipes as $cardRecipe): ?>
                    <?php include APP_ROOT . '/includes/recipe-card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?= pagination($total, $perPage, $page, $paginationBase) ?>
        <?php else: ?>
            <div class="empty-state" style="margin-top:26px">
                <div class="empty-icon">🍳</div>
                <h2>Tiada resepi sepadan</h2>
                <p>Cuba pilih kategori lain atau kosongkan tapisan kesukaran.</p>
                <a class="btn btn-primary" href="<?= url('semua-resepi') ?>">Lihat semua resepi</a>
            </div>
        <?php endif; ?>
    </div>
</section>
