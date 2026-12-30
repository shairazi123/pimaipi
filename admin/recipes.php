<?php
require_once __DIR__ . '/includes/bootstrap.php';

$adminActive = 'recipes';
$adminTitle = 'Resepi';
$adminSubtitle = 'Tambah, sunting dan urus semua resepi.';

if (is_post()) {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $return = (string) ($_POST['return'] ?? 'admin/recipes.php');
    if (!str_starts_with($return, 'admin/recipes.php')) {
        $return = 'admin/recipes.php';
    }

    if ($action === 'delete' && $id > 0) {
        $stmt = db()->prepare('SELECT image, title FROM recipes WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row) {
            db()->prepare('DELETE FROM recipes WHERE id = ?')->execute([$id]);
            if (!empty($row['image'])) {
                $path = APP_ROOT . '/uploads/recipes/' . basename($row['image']);
                if (is_file($path)) @unlink($path);
            }
            flash('success', 'Resepi “' . $row['title'] . '” telah dipadam.');
        }
    } elseif (($action === 'feature' || $action === 'unfeature') && $id > 0) {
        db()->prepare('UPDATE recipes SET is_featured = ? WHERE id = ?')->execute([$action === 'feature' ? 1 : 0, $id]);
        flash('success', $action === 'feature' ? 'Resepi ditanda sebagai pilihan editor.' : 'Tanda pilihan editor dibuang.');
    } elseif (($action === 'publish' || $action === 'draft') && $id > 0) {
        db()->prepare('UPDATE recipes SET status = ?, published_at = COALESCE(published_at, NOW()) WHERE id = ?')
            ->execute([$action === 'publish' ? 'published' : 'draft', $id]);
        flash('success', $action === 'publish' ? 'Resepi diterbitkan.' : 'Resepi disimpan sebagai draf.');
    }
    redirect($return);
}

$q = trim((string) ($_GET['q'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));
$source = trim((string) ($_GET['source'] ?? ''));
$category = (int) ($_GET['kategori'] ?? 0);
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $where[] = '(r.title LIKE ? OR r.tags LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if (in_array($status, ['published', 'draft'], true)) {
    $where[] = 'r.status = ?';
    $params[] = $status;
}
if ($category > 0) {
    $where[] = 'r.category_id = ?';
    $params[] = $category;
}
if (in_array($source, ['manual', 'ai'], true)) {
    $where[] = 'r.source = ?';
    $params[] = $source;
}
$whereSql = implode(' AND ', $where);

$countStmt = db()->prepare("SELECT COUNT(*) FROM recipes r WHERE $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare("SELECT r.*, c.name AS category_name FROM recipes r LEFT JOIN categories c ON c.id = r.category_id
                       WHERE $whereSql ORDER BY r.created_at DESC LIMIT ? OFFSET ?");
$i = 1;
foreach ($params as $p) {
    $stmt->bindValue($i++, $p, PDO::PARAM_STR);
}
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i, $offset, PDO::PARAM_INT);
$stmt->execute();
$recipes = $stmt->fetchAll();

$query = array_filter(['q' => $q, 'status' => $status, 'source' => $source, 'kategori' => $category ?: ''], fn ($v) => $v !== '');
$returnUrl = 'admin/recipes.php' . ($query ? '?' . http_build_query($query) : '');
$paginationBase = url('admin/recipes.php') . ($query ? '?' . http_build_query($query) : '');
$categories = get_categories(false);
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="page-actions">
    <p><strong><?= $total ?></strong> resepi ditemui<?= $q !== '' ? ' untuk “' . e($q) . '”' : '' ?>.</p>
    <div class="filter-row" style="margin:0">
        <form method="get" action="<?= $adminBase ?>/recipes.php">
            <label class="sr-only" for="q">Cari</label>
            <input type="search" id="q" name="q" value="<?= e($q) ?>" placeholder="Cari tajuk atau tag…">
            <select name="status" aria-label="Status">
                <option value="">Semua status</option>
                <option value="published" <?= $status === 'published' ? 'selected' : '' ?>>Terbit</option>
                <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draf</option>
            </select>
            <select name="kategori" aria-label="Kategori">
                <option value="">Semua kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= $category === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="source" aria-label="Sumber">
                <option value="">Semua sumber</option>
                <option value="manual" <?= $source === 'manual' ? 'selected' : '' ?>>Manual</option>
                <option value="ai" <?= $source === 'ai' ? 'selected' : '' ?>>AI</option>
            </select>
            <button type="submit" class="btn btn-ghost btn-sm">Tapis</button>
            <?php if ($query): ?><a href="<?= $adminBase ?>/recipes.php" class="btn-link">Reset</a><?php endif; ?>
        </form>
    </div>
</div>

<div class="card">
    <?php if ($recipes): ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                <tr>
                    <th>Resepi</th>
                    <th>Kategori</th>
                    <th>Status</th>
                    <th>Sumber</th>
                    <th>Dilihat</th>
                    <th>Tarikh</th>
                    <th class="text-right">Tindakan</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($recipes as $r): ?>
                    <tr>
                        <td>
                            <div class="table-title">
                                <img class="table-thumb" src="<?= e(img_url($r['image'])) ?>" alt="">
                                <div>
                                    <strong><?= e($r['title']) ?></strong>
                                    <small>/resepi/<?= e($r['slug']) ?></small>
                                </div>
                            </div>
                        </td>
                        <td><?= e($r['category_name'] ?? '—') ?></td>
                        <td>
                            <span class="badge badge--<?= $r['status'] === 'published' ? 'published' : 'draft' ?>"><?= $r['status'] === 'published' ? 'Terbit' : 'Draf' ?></span>
                            <?php if ($r['is_featured']): ?><span class="badge badge--new">Pilihan</span><?php endif; ?>
                        </td>
                        <td><span class="badge badge--<?= $r['source'] === 'ai' ? 'ai' : 'manual' ?>"><?= $r['source'] === 'ai' ? 'AI' : 'Manual' ?></span></td>
                        <td><?= number_format((int) $r['views']) ?></td>
                        <td class="nowrap row-muted"><?= e(format_date($r['published_at'] ?: $r['created_at'])) ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-ghost btn-sm" href="<?= $adminBase ?>/recipe-form.php?id=<?= (int) $r['id'] ?>">Edit</a>
                                <a class="btn btn-ghost btn-sm" href="<?= url('resepi/' . $r['slug']) ?>" target="_blank" rel="noopener" aria-label="Lihat"><?= icon('external', 'icon-xs') ?></a>
                                <form method="post" action="<?= $adminBase ?>/recipes.php" data-confirm="Padam resepi “<?= e($r['title']) ?>”? Tindakan ini tidak boleh dibatalkan.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                    <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                    <button type="submit" class="btn btn-danger btn-sm" aria-label="Padam"><?= icon('close', 'icon-xs') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= pagination($total, $perPage, $page, $paginationBase) ?>
    <?php else: ?>
        <div class="empty">
            <div class="empty-icon">🍳</div>
            <h3>Tiada resepi ditemui</h3>
            <p><?= $query ? 'Cuba ubah tapisan atau kata kunci carian.' : 'Mulakan dengan menambah resepi pertama anda.' ?></p>
            <a class="btn btn-primary" href="<?= $adminBase ?>/recipe-form.php"><?= icon('plus', 'icon-sm') ?> Tambah resepi</a>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
