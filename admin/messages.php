<?php
require_once __DIR__ . '/includes/bootstrap.php';

$adminActive = 'messages';
$adminTitle = 'Mesej';
$adminSubtitle = 'Mesej yang dihantar melalui borang hubungi.';

if (is_post()) {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    $return = (string) ($_POST['return'] ?? 'admin/messages.php');
    if (!str_starts_with($return, 'admin/messages.php')) {
        $return = 'admin/messages.php';
    }

    if ($action === 'read' && $id > 0) {
        db()->prepare('UPDATE messages SET is_read = 1 WHERE id = ?')->execute([$id]);
        redirect('admin/messages.php?view=' . $id);
    } elseif ($action === 'unread' && $id > 0) {
        db()->prepare('UPDATE messages SET is_read = 0 WHERE id = ?')->execute([$id]);
        flash('success', 'Mesej ditanda sebagai belum dibaca.');
    } elseif ($action === 'delete' && $id > 0) {
        db()->prepare('DELETE FROM messages WHERE id = ?')->execute([$id]);
        flash('success', 'Mesej dipadam.');
        redirect('admin/messages.php');
    } elseif ($action === 'read_all') {
        db()->prepare('UPDATE messages SET is_read = 1 WHERE is_read = 0')->execute();
        flash('success', 'Semua mesej ditanda sebagai telah dibaca.');
    }

    redirect($return);
}

$status = trim((string) ($_GET['status'] ?? ''));
$q = trim((string) ($_GET['q'] ?? ''));
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 20;
$viewId = (int) ($_GET['view'] ?? 0);

$where = ['1=1'];
$params = [];
if ($status === 'unread') {
    $where[] = 'm.is_read = 0';
} elseif ($status === 'read') {
    $where[] = 'm.is_read = 1';
}
if ($q !== '') {
    $where[] = '(m.name LIKE ? OR m.email LIKE ? OR m.subject LIKE ? OR m.message LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like, $like);
}
$whereSql = implode(' AND ', $where);

$countStmt = db()->prepare("SELECT COUNT(*) FROM messages m WHERE $whereSql");
$countStmt->execute($params);
$total = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$stmt = db()->prepare("SELECT m.* FROM messages m WHERE $whereSql ORDER BY m.created_at DESC LIMIT ? OFFSET ?");
$i = 1;
foreach ($params as $p) {
    $stmt->bindValue($i++, $p, PDO::PARAM_STR);
}
$stmt->bindValue($i++, $perPage, PDO::PARAM_INT);
$stmt->bindValue($i, $offset, PDO::PARAM_INT);
$stmt->execute();
$messages = $stmt->fetchAll();

$counts = ['all' => (int) db()->query('SELECT COUNT(*) FROM messages')->fetchColumn()];
$counts['unread'] = (int) db()->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
$counts['read'] = $counts['all'] - $counts['unread'];

$selected = null;
if ($viewId > 0) {
    $stmt = db()->prepare('SELECT * FROM messages WHERE id = ? LIMIT 1');
    $stmt->execute([$viewId]);
    $selected = $stmt->fetch() ?: null;
    if ($selected && (int) $selected['is_read'] === 0) {
        db()->prepare('UPDATE messages SET is_read = 1 WHERE id = ?')->execute([$viewId]);
        $selected['is_read'] = 1;
        $counts['unread'] = max(0, $counts['unread'] - 1);
        $counts['read']++;
    }
}

$query = array_filter(['status' => $status, 'q' => $q], fn ($v) => $v !== '');
$returnUrl = 'admin/messages.php' . ($query ? '?' . http_build_query($query) : '');
$paginationBase = url('admin/messages.php') . ($query ? '?' . http_build_query($query) : '');
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="page-actions">
    <div class="filter-row" style="margin-bottom:0">
        <a class="btn btn-ghost btn-sm<?= $status === '' ? ' btn-dark' : '' ?>" href="<?= $adminBase ?>/messages.php">Semua (<?= $counts['all'] ?>)</a>
        <a class="btn btn-ghost btn-sm<?= $status === 'unread' ? ' btn-dark' : '' ?>" href="<?= $adminBase ?>/messages.php?status=unread">Belum dibaca (<?= $counts['unread'] ?>)</a>
        <a class="btn btn-ghost btn-sm<?= $status === 'read' ? ' btn-dark' : '' ?>" href="<?= $adminBase ?>/messages.php?status=read">Telah dibaca (<?= $counts['read'] ?>)</a>
    </div>
    <?php if ($counts['unread'] > 0): ?>
        <form method="post" action="<?= $adminBase ?>/messages.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="read_all">
            <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
            <button type="submit" class="btn btn-ghost btn-sm"><?= icon('check', 'icon-xs') ?> Tanda semua dibaca</button>
        </form>
    <?php endif; ?>
</div>

<div class="filter-row">
    <form method="get" action="<?= $adminBase ?>/messages.php" style="margin-left:auto">
        <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari nama, e-mel atau mesej…">
        <button class="btn btn-ghost btn-sm" type="submit">Cari</button>
    </form>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head">
            <div><h2>Peti masuk</h2><p><?= $total ?> mesej ditemui.</p></div>
        </div>
        <?php if ($messages): ?>
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Daripada</th><th>Subjek</th><th>Tarikh</th><th class="text-right">Tindakan</th></tr></thead>
                    <tbody>
                    <?php foreach ($messages as $m): ?>
                        <tr<?= $viewId === (int) $m['id'] ? ' style="background:#FDF3EA"' : '' ?>>
                            <td>
                                <strong style="display:block;font-size:12.5px">
                                    <?php if ((int) $m['is_read'] === 0): ?><span class="status-dot" title="Belum dibaca"></span><?php endif; ?>
                                    <?= e($m['name']) ?>
                                </strong>
                                <small class="row-muted"><?= e($m['email'] ?: '—') ?></small>
                            </td>
                            <td style="max-width:280px">
                                <strong style="display:block;font-size:12px;font-weight:<?= (int) $m['is_read'] === 0 ? '800' : '600' ?>">
                                    <?= e($m['subject'] !== '' ? excerpt_text($m['subject'], 48) : '(Tiada subjek)') ?>
                                </strong>
                                <small class="row-muted"><?= e(excerpt_text($m['message'], 60)) ?></small>
                            </td>
                            <td class="nowrap row-muted"><?= e(time_ago($m['created_at'])) ?></td>
                            <td>
                                <div class="table-actions">
                                    <a class="btn btn-ghost btn-sm" href="<?= $adminBase ?>/messages.php?view=<?= (int) $m['id'] ?><?= $query ? '&' . e(http_build_query($query)) : '' ?>">Baca</a>
                                    <form method="post" action="<?= $adminBase ?>/messages.php" data-confirm="Padam mesej ini?">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= (int) $m['id'] ?>">
                                        <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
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
                <div class="empty-icon">✉️</div>
                <h3>Tiada mesej</h3>
                <p><?= $q !== '' ? 'Tiada mesej sepadan dengan carian anda.' : 'Mesej daripada borang hubungi akan muncul di sini.' ?></p>
            </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <?php if ($selected): ?>
            <div class="card-head">
                <div>
                    <h2><?= e($selected['subject'] !== '' ? $selected['subject'] : '(Tiada subjek)') ?></h2>
                    <p><?= e(format_date($selected['created_at'], true)) ?></p>
                </div>
                <a href="<?= $adminBase ?>/messages.php" class="btn-link">Tutup</a>
            </div>
            <div class="card-body">
                <div class="mini-list" style="margin-bottom:16px">
                    <div class="mini-item">
                        <span class="mini-body">
                            <strong><?= e($selected['name']) ?></strong>
                            <small><a href="mailto:<?= e($selected['email']) ?>"><?= e($selected['email'] ?: 'Tiada e-mel') ?></a></small>
                        </span>
                        <span class="mini-meta">IP: <?= e($selected['ip'] ?: '—') ?></span>
                    </div>
                </div>
                <div style="font-size:13px;line-height:1.8;color:var(--ink-soft);white-space:pre-line;padding:14px;background:#FBF7F0;border:1px solid var(--line);border-radius:10px"><?= e($selected['message']) ?></div>
                <div class="form-actions" style="margin-top:16px">
                    <?php if ($selected['email'] !== ''): ?>
                        <a class="btn btn-primary btn-sm" href="mailto:<?= e($selected['email']) ?>?subject=<?= e(rawurlencode('Re: ' . ($selected['subject'] !== '' ? $selected['subject'] : 'Mesej Pimaipi Resepi'))) ?>"><?= icon('send', 'icon-xs') ?> Balas e-mel</a>
                    <?php endif; ?>
                    <form method="post" action="<?= $adminBase ?>/messages.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="unread">
                        <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
                        <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                        <button type="submit" class="btn btn-ghost btn-sm">Tanda belum dibaca</button>
                    </form>
                    <span class="spacer"></span>
                    <form method="post" action="<?= $adminBase ?>/messages.php" data-confirm="Padam mesej ini?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $selected['id'] ?>">
                        <input type="hidden" name="return" value="<?= e($returnUrl) ?>">
                        <button type="submit" class="btn btn-danger btn-sm"><?= icon('close', 'icon-xs') ?> Padam</button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="empty" style="padding:70px 24px">
                <div class="empty-icon">💌</div>
                <h3>Pilih satu mesej</h3>
                <p>Klik “Baca” untuk melihat kandungan penuh mesej di sini.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
