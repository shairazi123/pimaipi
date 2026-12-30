<?php
require_once __DIR__ . '/includes/bootstrap.php';

$adminActive = 'dashboard';
$adminTitle = 'Dashboard';
$adminSubtitle = 'Gambaran keseluruhan dapur Pimaipi hari ini.';

$published = (int) db()->query("SELECT COUNT(*) FROM recipes WHERE status = 'published'")->fetchColumn();
$drafts = (int) db()->query("SELECT COUNT(*) FROM recipes WHERE status = 'draft'")->fetchColumn();
$totalViews = (int) db()->query('SELECT COALESCE(SUM(views), 0) FROM recipes')->fetchColumn();
$pendingComments = (int) db()->query("SELECT COUNT(*) FROM comments WHERE status = 'pending'")->fetchColumn();
$unreadMessages = (int) db()->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
$aiRecipes = (int) db()->query("SELECT COUNT(*) FROM recipes WHERE source = 'ai'")->fetchColumn();

$latest = db()->query("SELECT r.id, r.title, r.slug, r.image, r.status, r.views, r.published_at, r.source, c.name AS category_name
                       FROM recipes r LEFT JOIN categories c ON c.id = r.category_id
                       ORDER BY r.created_at DESC LIMIT 5")->fetchAll();
$topRecipes = db()->query("SELECT id, title, slug, views, rating_sum, rating_count FROM recipes WHERE status = 'published' ORDER BY views DESC LIMIT 4")->fetchAll();
$catStats = db()->query("SELECT c.name, c.color, COUNT(r.id) AS total
                         FROM categories c LEFT JOIN recipes r ON r.category_id = c.id AND r.status = 'published'
                         GROUP BY c.id ORDER BY total DESC")->fetchAll();
$maxCat = max(1, ...array_map(fn ($c) => (int) $c['total'], $catStats ?: [['total' => 1]]));
$aiLogs = db()->query('SELECT * FROM ai_logs ORDER BY created_at DESC LIMIT 5')->fetchAll();
$aiEnabled = setting('ai_enabled') === '1';
$hasAiKey = setting('ai_api_key') !== '';
$lastAiRun = setting('ai_last_run');
$aiRecipeCount = $aiRecipes;
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="stat-grid">
    <div class="stat-card" style="--stat:#C2410C;--stat-soft:#FDE6D8">
        <?= icon('book', 'icon-sm stat-icon') ?>
        <span class="stat-label">Resepi terbit</span>
        <strong class="stat-value"><?= number_format($published) ?></strong>
        <span class="stat-note"><?= $drafts ?> draf belum terbit</span>
    </div>
    <div class="stat-card" style="--stat:#0369A1;--stat-soft:#E0F2FE">
        <?= icon('eye', 'icon-sm stat-icon') ?>
        <span class="stat-label">Jumlah dilihat</span>
        <strong class="stat-value"><?= number_format($totalViews) ?></strong>
        <span class="stat-note">Sepanjang masa</span>
    </div>
    <div class="stat-card" style="--stat:#B45309;--stat-soft:#FEF3C7">
        <?= icon('heart', 'icon-sm stat-icon') ?>
        <span class="stat-label">Ulasan menunggu</span>
        <strong class="stat-value"><?= number_format($pendingComments) ?></strong>
        <span class="stat-note"><a href="<?= $adminBase ?>/comments.php?status=pending" style="color:var(--terracotta-dark);font-weight:700">Semak sekarang →</a></span>
    </div>
    <div class="stat-card" style="--stat:#14532D;--stat-soft:#E7F5EA">
        <?= icon('sparkles', 'icon-sm stat-icon') ?>
        <span class="stat-label">Resepi AI</span>
        <strong class="stat-value"><?= number_format($aiRecipeCount) ?></strong>
        <span class="stat-note"><?= $aiEnabled ? 'Automasi aktif' : 'Automasi tidak aktif' ?></span>
    </div>
</div>

<div class="grid-2">
    <div class="stack">
        <div class="card">
            <div class="card-head">
                <div>
                    <h2>Resepi terkini</h2>
                    <p>5 rekod terbaharu dalam pangkalan data.</p>
                </div>
                <a href="<?= $adminBase ?>/recipes.php" class="btn btn-ghost btn-sm">Semua resepi</a>
            </div>
            <?php if ($latest): ?>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Resepi</th><th>Kategori</th><th>Status</th><th>Dilihat</th><th></th></tr></thead>
                        <tbody>
                        <?php foreach ($latest as $r): ?>
                            <tr>
                                <td>
                                    <div class="table-title">
                                        <img class="table-thumb" src="<?= e(img_url($r['image'])) ?>" alt="">
                                        <div>
                                            <strong><?= e($r['title']) ?></strong>
                                            <small><?= e(format_date($r['published_at'])) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= e($r['category_name'] ?? '—') ?></td>
                                <td>
                                    <span class="badge badge--<?= $r['status'] === 'published' ? 'published' : 'draft' ?>"><?= $r['status'] === 'published' ? 'Terbit' : 'Draf' ?></span>
                                    <?php if ($r['source'] === 'ai'): ?><span class="badge badge--ai">AI</span><?php endif; ?>
                                </td>
                                <td><?= number_format((int) $r['views']) ?></td>
                                <td class="text-right nowrap">
                                    <a class="btn btn-ghost btn-sm" href="<?= $adminBase ?>/recipe-form.php?id=<?= (int) $r['id'] ?>">Edit</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty"><div class="empty-icon">🍳</div><h3>Belum ada resepi</h3><p>Mulakan dengan menambah resepi pertama.</p><a class="btn btn-primary" href="<?= $adminBase ?>/recipe-form.php">Tambah resepi</a></div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-head">
                <div><h2>Taburan kategori</h2><p>Bilangan resepi terbit mengikut kategori.</p></div>
            </div>
            <div class="card-body">
                <div class="bar-list">
                    <?php foreach ($catStats as $cat): ?>
                        <div class="bar-item">
                            <span><?= e($cat['name']) ?></span>
                            <div class="bar-track"><div class="bar-fill" style="width: <?= max(2, ((int) $cat['total'] / $maxCat) * 100) ?>%; background: <?= e($cat['color']) ?>"></div></div>
                            <span><?= (int) $cat['total'] ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-head">
                <div><h2>Status AI</h2><p>Automasi resepi harian.</p></div>
                <span class="badge badge--<?= $aiEnabled ? 'published' : 'draft' ?>"><?= $aiEnabled ? 'Aktif' : 'Tidak aktif' ?></span>
            </div>
            <div class="card-body">
                <div class="mini-list" style="margin-bottom:14px">
                    <div class="mini-item">
                        <span class="mini-body">
                            <strong><span class="status-dot<?= $aiEnabled ? '' : ' status-dot--off' ?>"></span> Automasi harian</strong>
                            <small><?= $aiEnabled ? 'Dijadualkan melalui cron / Task Scheduler' : 'Hidupkan di halaman AI & Automasi' ?></small>
                        </span>
                    </div>
                    <div class="mini-item">
                        <span class="mini-body">
                            <strong>Kunci API</strong>
                            <small><?= $hasAiKey ? 'Telah disimpan' : 'Belum ditetapkan' ?></small>
                        </span>
                    </div>
                    <div class="mini-item">
                        <span class="mini-body">
                            <strong>Kali terakhir jana</strong>
                            <small><?= $lastAiRun !== '' ? e(format_date($lastAiRun, true)) : 'Belum pernah' ?></small>
                        </span>
                    </div>
                </div>
                <?php if (!$hasAiKey): ?>
                    <div class="callout callout--warm" style="margin-bottom:12px">
                        <?= icon('alert', 'icon-sm') ?>
                        <span>Masukkan kunci API pembekal AI untuk mula menjana resepi secara automatik.</span>
                    </div>
                <?php endif; ?>
                <a href="<?= $adminBase ?>/ai.php" class="btn btn-primary btn-block"><?= icon('sparkles', 'icon-sm') ?> Urus AI & Automasi</a>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>Tindakan pantas</h2></div></div>
            <div class="card-body">
                <div class="quick-actions">
                    <a class="quick-action" href="<?= $adminBase ?>/recipe-form.php"><?= icon('plus', 'icon-sm') ?> Resepi baharu</a>
                    <a class="quick-action" href="<?= $adminBase ?>/categories.php"><?= icon('utensils', 'icon-sm') ?> Kategori</a>
                    <a class="quick-action" href="<?= $adminBase ?>/comments.php?status=pending"><?= icon('heart', 'icon-sm') ?> Semak ulasan (<?= $pendingComments ?>)</a>
                    <a class="quick-action" href="<?= $adminBase ?>/messages.php"><?= icon('mail', 'icon-sm') ?> Mesej (<?= $unreadMessages ?>)</a>
                    <a class="quick-action" href="<?= $adminBase ?>/visitors.php"><?= icon('eye', 'icon-sm') ?> Laporan pengunjung</a>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>Paling dilihat</h2></div></div>
            <div class="card-body" style="padding-top:4px;padding-bottom:8px">
                <div class="mini-list">
                    <?php foreach ($topRecipes as $r): ?>
                        <div class="mini-item">
                            <div class="mini-body">
                                <strong><?= e($r['title']) ?></strong>
                                <small><?= number_format((int) $r['views']) ?> dilihat · <?= (int) $r['rating_count'] ?> penilaian</small>
                            </div>
                            <a href="<?= url('resepi/' . $r['slug']) ?>" target="_blank" rel="noopener" class="mini-meta">Lihat ↗</a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php if ($aiLogs): ?>
            <div class="card">
                <div class="card-head"><div><h2>Log AI terkini</h2></div><a href="<?= $adminBase ?>/ai.php#logs" class="btn-link">Semua</a></div>
                <div class="card-body" style="padding-top:6px;padding-bottom:10px">
                    <div class="log-list">
                        <?php foreach ($aiLogs as $log): ?>
                            <div class="log-item">
                                <span class="log-dot<?= $log['status'] === 'error' ? ' log-dot--error' : '' ?>"></span>
                                <div class="log-body">
                                    <strong><?= e($log['type']) ?> · <?= e($log['status']) ?></strong>
                                    <p><?= e(mb_substr((string) $log['message'], 0, 90)) ?></p>
                                </div>
                                <span class="log-date"><?= e(time_ago($log['created_at'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
