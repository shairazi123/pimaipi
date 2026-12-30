<?php
$category = get_category_by_slug($categorySlug ?? '');
if (!$category) {
    http_response_code(404);
    $pageTitle = 'Kategori tidak ditemui';
    $noIndex = true;
    echo '<section class="error-page"><div class="container"><div class="error-code">404</div><h1>Kategori tidak ditemui</h1><p>Kategori ini mungkin telah dialihkan. Terokai kategori lain di bawah.</p><a class="btn btn-primary" href="' . url('semua-resepi') . '">Lihat semua resepi</a></div></section>';
    return;
}

$perPage = 9;
$page = max(1, (int) ($_GET['page'] ?? 1));
$sort = trim((string) ($_GET['susun'] ?? 'terbaru'));
$order = match ($sort) {
    'popular' => 'r.views DESC, r.published_at DESC',
    'penilaian' => '(r.rating_sum / GREATEST(r.rating_count, 1)) DESC, r.rating_count DESC',
    default => 'r.published_at DESC',
};
if (!in_array($sort, ['popular', 'penilaian'], true)) {
    $sort = 'terbaru';
}

$countStmt = db()->prepare("SELECT COUNT(*) FROM recipes WHERE status = 'published' AND category_id = ?");
$countStmt->execute([(int) $category['id']]);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare("SELECT r.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color, c.icon AS category_icon
                       FROM recipes r LEFT JOIN categories c ON c.id = r.category_id
                       WHERE r.status = 'published' AND r.category_id = ?
                       ORDER BY $order LIMIT ? OFFSET ?");
$stmt->bindValue(1, (int) $category['id'], PDO::PARAM_INT);
$stmt->bindValue(2, $perPage, PDO::PARAM_INT);
$stmt->bindValue(3, $offset, PDO::PARAM_INT);
$stmt->execute();
$recipes = $stmt->fetchAll();

$pageTitle = 'Resepi ' . $category['name'];
$pageDescription = $category['description'] ?: 'Koleksi resepi ' . $category['name'] . ' Pimaipi.';
$canonical = url('kategori/' . $category['slug']);
$paginationBase = url('kategori/' . $category['slug']) . ($sort !== 'terbaru' ? '?susun=' . urlencode($sort) : '');
$color = category_color($category);
?>

<section class="page-head" style="background: linear-gradient(to bottom, <?= e($color) ?>12, transparent)">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= url() ?>">Utama</a><span>/</span>
            <a href="<?= url('semua-resepi') ?>">Semua resepi</a><span>/</span>
            <span aria-current="page"><?= e($category['name']) ?></span>
        </nav>
        <div class="page-head-inner">
            <div>
                <span class="cat-pill" style="color: <?= e($color) ?>; margin-bottom:10px"><?= e($category['icon']) ?> Kategori</span>
                <h1><?= e($category['name']) ?></h1>
                <p><?= e($category['description']) ?></p>
            </div>
            <div class="page-head-aside">
                <strong><?= $total ?></strong>
                resepi dalam kategori ini
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="filter-bar" style="justify-content:space-between">
            <a class="filter-pill" href="<?= url('semua-resepi') ?>">← Semua kategori</a>
            <form method="get" action="<?= url('kategori/' . $category['slug']) ?>" class="filter-bar" style="padding:0">
                <label class="sr-only" for="catSort">Susun</label>
                <select id="catSort" name="susun" class="filter-pill" onchange="this.form.submit()" style="padding-right:30px">
                    <option value="terbaru" <?= $sort === 'terbaru' ? 'selected' : '' ?>>Terbaru</option>
                    <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Paling dilihat</option>
                    <option value="penilaian" <?= $sort === 'penilaian' ? 'selected' : '' ?>>Penilaian tertinggi</option>
                </select>
                <noscript><button type="submit" class="btn btn-primary btn-sm">Susun</button></noscript>
            </form>
        </div>

        <?php if ($recipes): ?>
            <div class="recipe-grid" style="margin-top:26px">
                <?php foreach ($recipes as $cardRecipe): ?>
                    <?php include APP_ROOT . '/includes/recipe-card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?= pagination($total, $perPage, $page, $paginationBase) ?>
        <?php else: ?>
            <div class="empty-state" style="margin-top:26px">
                <div class="empty-icon"><?= e($category['icon']) ?></div>
                <h2>Belum ada resepi di sini</h2>
                <p>Kami sedang mengumpul resepi untuk kategori ini. Sementara itu, jelajah kategori lain dahulu.</p>
                <a class="btn btn-primary" href="<?= url('semua-resepi') ?>">Lihat semua resepi</a>
            </div>
        <?php endif; ?>
    </div>
</section>
