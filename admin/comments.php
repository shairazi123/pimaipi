<?php
require_once __DIR__ . '/includes/bootstrap.php';

$adminActive = 'comments';
$adminTitle = 'Ulasan';
$adminSubtitle = 'Semak dan urus ulasan pembaca.';

if (is_post()) {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $return = (string) ($_POST['return'] ?? 'admin/comments.php');
    if (!str_starts_with($return, 'admin/comments.php')) {
        $return = 'admin/comments.php';
    }
    if ($id > 0 && in_array($action, ['approve', 'spam', 'pending'], true)) {
        $status = $action === 'approve' ? 'approved' : ($action === 'spam' ? 'spam' : 'pending');
        db()->prepare('UPDATE comments SET status = ? WHERE id = ?')->execute([$status, $id]);
        flash('success', 'Status ulasan dikemas kini.');
    } elseif ($action === 'delete' && $id > 0) {
        db()->prepare('DELETE FROM comments WHERE id = ?')->execute([$id]);
        flash('success', 'Ulasan dipadam.');
    }
    redirect($return);
}

$status = trim((string) ($_GET['status'] ?? ''));
$q = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;

$where = ['1=1'];
$params = [];
if (in_array($status, ['pending', 'approved', 'spam'], true)) {
    $where[] = 'cm.status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $where[] = '(cm.name LIKE ? OR cm.email LIKE ? OR cm.comment LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$whereSql = implode(' AND ', $where);

$countStmt = db()->prepare("SELECT COUNT(*) FROM comments cm WHERE $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare("SELECT cm.*, r.title AS recipe_title, r.slug AS recipe_slug
                       FROM comments cm LEFT JOIN recipes r ON r.id = cm.recipe_id
                       WHERE $whereSql ORDER BY cm.created_at DESC LIMIT ? OFFSET ?");
$i = 1;
foreach ($params as $p) {
    $stmt->bindValue($i++, $p, PDO::PARAM_STR);
}
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i, $offset, PDO::PARAM_INT);
$stmt->execute();
$comments = $stmt->fetchAll();

$counts = ['all' => (int) db()->query('SELECT COUNT(*) FROM comments')->fetchColumn()];
foreach (['pending', 'approved', 'spam'] as $s) {
    $counts[$s] = (int) db()->query("SELECT COUNT(*) FROM comments WHERE status = '$s'")->fetchColumn();
}

$query = array_filter(['status' => $status, 'q' => $q], fn ($v) => $v !== '');
$returnUrl = 'admin/comments.php' . ($query ? '?' . http_build_query($query) : '');
$paginationBase = url('admin/comments.php') . ($query ? '?' . http_build_query($query) : '');
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="filter-row">
    <a class="btn btn-ghost btn-sm<?= $status === '' ? ' btn-dark' : '' ?>" href="<?= $adminBase ?>/comments.php">Semua (<?= $counts['all'] ?>)</a>
    <a class="btn btn-ghost btn-sm<?= $status === 'pending' ? ' btn-dark' : '' ?>" href="<?= $adminBase ?>/comments.php?status=pending">Menunggu (<?= $counts['pending'] ?>)</a>
    <a class="btn btn-ghost btn-sm<?= $status === 'approved' ? ' btn-dark' : '' ?>" href="<?= $adminBase ?>/comments.php?status=approved">Diluluskan (<?= $counts['approved'] ?>)</a>
    <a class="btn btn-ghost btn-sm<?= $status === 'spam' ? ' btn-dark' : '' ?>" href="<?= $adminBase ?>/comments.php?status=spam">Spam (<?= $counts['spam'] ?>)</a>
    <form method="get" action="<?= $adminBase ?>/comments.php" style="margin-left:auto">
        <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama, e-mel atau ulasan…">
        <button class="btn btn-ghost btn-sm" type="submit">Cari</button>
    </form>
</div>

<div class="card">
    <?php if ($comments): ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Pengulas</th><th>Ulasan</th><th>Resepi</th><th>Status</th><th>Tarikh</th><th class="text-right">Tindakan</th></tr></thead>
                <tbody>
                <?php foreach ($comments as $c): ?>
                    <tr>
                        <td>
                            <strong style="display:block;font-size:12.5px"><?= e($c['name']) ?></strong>
                            <small class="row-muted"><?= e($c['email'] ?: '—') ?></small>
                        </td>
                        <td style="max-width:320px">
                            <p style="font-size:12px;line-height:1.55"><?= nl2br(e($c['comment'])) ?></p>
                        </td>
                        <td>
                            <?php if ($c['recipe_slug']): ?>
                                <a href="<?= url('resepi/' . $c['recipe_slug']) ?>" target="_blank" rel="noopener" class="btn-link" style="font-size:11.5px"><?= e(excerpt_text((string) $c['recipe_title'], 36)) ?> ↗</a>
                            <?php else: ?>
                                <span class="row-muted">—</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge badge--<?= e($c['status']) ?>"><?= $c['status'] === 'approved' ? 'Diluluskan' : ($c['status'] === 'pending' ? 'Menunggu' : 'Spam') ?></span></td>
                        <td class="nowrap row-muted"><?= e(time_ago($c['created_at'])) ?></td>
                        <td>
                            <div class="table-actions">
                                <?php if ($c['status'] !== 'approved'): ?>
                                    <form method="post" action="<?= $adminBase ?>/comments.php">
                                        <?= csrf_field() ?><input type="hidden" name="action" value="approve"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                        <button class="btn btn-ghost btn-sm" type="submit">Lulus</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($c['status'] !== 'spam'): ?>
                                    <form method="post" action="<?= $adminBase ?>/comments.php">
                                        <?= csrf_field() ?><input type="hidden" name="action" value="spam"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                        <button class="btn btn-ghost btn-sm" type="submit">Spam</button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="<?= $adminBase ?>/comments.php" data-confirm="Padam ulasan ini?">
                                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                                    <button class="btn btn-danger btn-sm" type="submit" aria-label="Padam"><?= icon('close', 'icon-xs') ?></button>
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
            <div class="empty-icon">💬</div>
            <h3>Tiada ulasan</h3>
            <p><?= $q !== '' ? 'Tiada ulasan sepadan dengan carian anda.' : 'Ulasan pembaca akan muncul di sini untuk semakan.' ?></p>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
