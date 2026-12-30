<?php
require_once __DIR__ . '/includes/bootstrap.php';

$adminActive = 'visitors';
$adminTitle = 'Laporan Pengunjung';
$adminSubtitle = 'Statistik pelawat, paparan halaman dan sumber trafik.';

$range = (string) ($_GET['range'] ?? '30d');
$today = date('Y-m-d');
$from = $today;
$to = $today;

if ($range === 'today') {
    $from = $to = $today;
} elseif ($range === '7d') {
    $from = date('Y-m-d', strtotime('-6 days'));
} elseif ($range === '30d') {
    $from = date('Y-m-d', strtotime('-29 days'));
} elseif ($range === '90d') {
    $from = date('Y-m-d', strtotime('-89 days'));
} elseif ($range === 'all') {
    $from = '2020-01-01';
} elseif ($range === 'custom') {
    $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['from'] ?? '')) ? (string) $_GET['from'] : date('Y-m-d', strtotime('-29 days'));
    $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['to'] ?? '')) ? (string) $_GET['to'] : $today;
    if ($from > $to) {
        [$from, $to] = [$to, $from];
    }
}

$countryFilter = strtoupper(trim((string) ($_GET['country'] ?? '')));
if (!preg_match('/^[A-Z]{2}$/', $countryFilter)) {
    $countryFilter = '';
}
$deviceFilter = (string) ($_GET['device'] ?? '');
if (!in_array($deviceFilter, ['', 'Desktop', 'Mobile', 'Tablet', 'Bot'], true)) {
    $deviceFilter = '';
}
$botFilter = (string) ($_GET['bot'] ?? 'all');
if (!in_array($botFilter, ['all', 'human', 'bot'], true)) {
    $botFilter = 'all';
}

$perPage = 25;
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = ['DATE(created_at) BETWEEN ? AND ?'];
$params = [$from, $to];
if ($countryFilter !== '') {
    $where[] = 'country = ?';
    $params[] = $countryFilter;
}
if ($deviceFilter !== '') {
    $where[] = 'device_type = ?';
    $params[] = $deviceFilter;
}
if ($botFilter === 'human') {
    $where[] = 'is_bot = 0';
} elseif ($botFilter === 'bot') {
    $where[] = 'is_bot = 1';
}
$whereSql = implode(' AND ', $where);

$summary = db()->prepare(
    "SELECT COUNT(*) AS views,
            COUNT(DISTINCT visitor_id) AS uniques,
            COUNT(DISTINCT ip) AS unique_ips,
            COALESCE(SUM(is_bot = 0), 0) AS humans,
            COALESCE(SUM(is_bot = 1), 0) AS bots
     FROM visitors WHERE $whereSql"
);
$summary->execute($params);
$summary = $summary->fetch() ?: ['views' => 0, 'uniques' => 0, 'unique_ips' => 0, 'humans' => 0, 'bots' => 0];

$todaySummary = db()->query(
    "SELECT COUNT(*) AS views, COUNT(DISTINCT visitor_id) AS uniques
     FROM visitors WHERE DATE(created_at) = CURDATE()"
)->fetch() ?: ['views' => 0, 'uniques' => 0];

$singlePage = db()->prepare(
    "SELECT COUNT(*) AS c FROM (
        SELECT visitor_id FROM visitors WHERE $whereSql GROUP BY visitor_id HAVING COUNT(*) = 1
     ) t"
);
$singlePage->execute($params);
$singlePageCount = (int) ($singlePage->fetchColumn() ?: 0);

$newVisitors = db()->prepare(
    "SELECT COUNT(DISTINCT v.visitor_id) AS c
     FROM visitors v
     WHERE $whereSql
       AND NOT EXISTS (
            SELECT 1 FROM visitors v2
            WHERE v2.visitor_id = v.visitor_id
              AND DATE(v2.created_at) < ?
       )"
);
$newVisitors->execute(array_merge($params, [$from]));
$newVisitorCount = (int) ($newVisitors->fetchColumn() ?: 0);

$daysInRange = max(1, (int) ((strtotime($to) - strtotime($from)) / 86400) + 1);
$avgPerDay = (int) round(((int) $summary['views']) / $daysInRange);

$trendStmt = db()->prepare(
    "SELECT DATE(created_at) AS d, COUNT(*) AS views, COUNT(DISTINCT visitor_id) AS uniques
     FROM visitors WHERE $whereSql GROUP BY DATE(created_at) ORDER BY d"
);
$trendStmt->execute($params);
$trendRows = $trendStmt->fetchAll();
$trendMap = [];
foreach ($trendRows as $row) {
    $trendMap[$row['d']] = $row;
}
$trend = [];
$cursor = strtotime($from);
$end = strtotime($to);
while ($cursor <= $end) {
    $d = date('Y-m-d', $cursor);
    $trend[] = [
        'date' => $d,
        'views' => (int) ($trendMap[$d]['views'] ?? 0),
        'uniques' => (int) ($trendMap[$d]['uniques'] ?? 0),
    ];
    $cursor = strtotime('+1 day', $cursor);
}
$maxTrend = max(1, ...array_map(fn ($r) => $r['views'], $trend ?: [['views' => 1]]));

$pagesStmt = db()->prepare(
    "SELECT path, page_title, COUNT(*) AS views, COUNT(DISTINCT visitor_id) AS uniques
     FROM visitors WHERE $whereSql GROUP BY path, page_title ORDER BY views DESC LIMIT 15"
);
$pagesStmt->execute($params);
$topPages = $pagesStmt->fetchAll();

$refStmt = db()->prepare(
    "SELECT referrer, COUNT(*) AS views, COUNT(DISTINCT visitor_id) AS uniques
     FROM visitors WHERE $whereSql AND referrer <> ''
     GROUP BY referrer ORDER BY views DESC LIMIT 15"
);
$refStmt->execute($params);
$topReferrers = $refStmt->fetchAll();

$countryStmt = db()->prepare(
    "SELECT COALESCE(NULLIF(country, ''), '??') AS country, COUNT(*) AS views, COUNT(DISTINCT visitor_id) AS uniques
     FROM visitors WHERE $whereSql GROUP BY country ORDER BY views DESC LIMIT 20"
);
$countryStmt->execute($params);
$topCountries = $countryStmt->fetchAll();

$deviceStmt = db()->prepare("SELECT device_type, COUNT(*) AS views, COUNT(DISTINCT visitor_id) AS uniques FROM visitors WHERE $whereSql GROUP BY device_type ORDER BY views DESC");
$deviceStmt->execute($params);
$devices = $deviceStmt->fetchAll();

$browserStmt = db()->prepare("SELECT browser, COUNT(*) AS views FROM visitors WHERE $whereSql GROUP BY browser ORDER BY views DESC");
$browserStmt->execute($params);
$browsers = $browserStmt->fetchAll();

$osStmt = db()->prepare("SELECT os, COUNT(*) AS views FROM visitors WHERE $whereSql GROUP BY os ORDER BY views DESC");
$osStmt->execute($params);
$oses = $osStmt->fetchAll();

$recipeStmt = db()->prepare(
    "SELECT path, page_title, COUNT(*) AS views, COUNT(DISTINCT visitor_id) AS uniques
     FROM visitors WHERE $whereSql AND path LIKE 'resepi/%'
     GROUP BY path, page_title ORDER BY views DESC LIMIT 10"
);
$recipeStmt->execute($params);
$topRecipes = $recipeStmt->fetchAll();

$countStmt = db()->prepare("SELECT COUNT(*) FROM visitors WHERE $whereSql");
$countStmt->execute($params);
$totalRecent = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecent / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$recentStmt = db()->prepare(
    "SELECT id, visitor_id, ip, country, path, page_title, referrer, device_type, browser, os, is_bot, created_at
     FROM visitors WHERE $whereSql ORDER BY created_at DESC, id DESC LIMIT $perPage OFFSET $offset"
);
$recentStmt->execute($params);
$recentVisits = $recentStmt->fetchAll();

$countryList = db()->query("SELECT DISTINCT country FROM visitors WHERE country <> '' ORDER BY country")->fetchAll(PDO::FETCH_COLUMN);
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="card" style="margin-bottom:16px">
    <div class="card-head"><div><h2>Penapis laporan</h2><p>Pilih julat tarikh dan penapis untuk kemaskini statistik.</p></div></div>
    <div class="card-body">
        <form method="get" class="form-row" style="align-items:end;gap:10px;flex-wrap:wrap">
            <div class="field">
                <label>Julat</label>
                <select name="range" onchange="this.form.submit()">
                    <option value="today" <?= $range === 'today' ? 'selected' : '' ?>>Hari ini</option>
                    <option value="7d" <?= $range === '7d' ? 'selected' : '' ?>>7 hari</option>
                    <option value="30d" <?= $range === '30d' ? 'selected' : '' ?>>30 hari</option>
                    <option value="90d" <?= $range === '90d' ? 'selected' : '' ?>>90 hari</option>
                    <option value="all" <?= $range === 'all' ? 'selected' : '' ?>>Semua masa</option>
                    <option value="custom" <?= $range === 'custom' ? 'selected' : '' ?>>Tersuai</option>
                </select>
            </div>
            <div class="field">
                <label>Dari</label>
                <input type="date" name="from" value="<?= e($from) ?>">
            </div>
            <div class="field">
                <label>Hingga</label>
                <input type="date" name="to" value="<?= e($to) ?>">
            </div>
            <div class="field">
                <label>Negara</label>
                <select name="country">
                    <option value="">Semua</option>
                    <?php foreach ($countryList as $c): ?>
                        <option value="<?= e($c) ?>" <?= $countryFilter === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Peranti</label>
                <select name="device">
                    <option value="">Semua</option>
                    <?php foreach (['Desktop', 'Mobile', 'Tablet', 'Bot'] as $d): ?>
                        <option value="<?= e($d) ?>" <?= $deviceFilter === $d ? 'selected' : '' ?>><?= e($d) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label>Jenis</label>
                <select name="bot">
                    <option value="all" <?= $botFilter === 'all' ? 'selected' : '' ?>>Semua</option>
                    <option value="human" <?= $botFilter === 'human' ? 'selected' : '' ?>>Manusia</option>
                    <option value="bot" <?= $botFilter === 'bot' ? 'selected' : '' ?>>Bot</option>
                </select>
            </div>
            <div class="field">
                <button type="submit" class="btn btn-primary">Tapis</button>
            </div>
        </form>
        <p style="margin:8px 0 0;color:var(--muted);font-size:13px">
            Julat aktif: <strong><?= e($from) ?></strong> hingga <strong><?= e($to) ?></strong> (<?= number_format($daysInRange) ?> hari).
        </p>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card" style="--stat:#C2410C;--stat-soft:#FDE6D8">
        <?= icon('eye', 'icon-sm stat-icon') ?>
        <span class="stat-label">Paparan halaman</span>
        <strong class="stat-value"><?= number_format((int) $summary['views']) ?></strong>
        <span class="stat-note"><?= number_format($avgPerDay) ?> purata / hari</span>
    </div>
    <div class="stat-card" style="--stat:#0369A1;--stat-soft:#E0F2FE">
        <?= icon('users', 'icon-sm stat-icon') ?>
        <span class="stat-label">Pelawat unik</span>
        <strong class="stat-value"><?= number_format((int) $summary['uniques']) ?></strong>
        <span class="stat-note"><?= number_format($newVisitorCount) ?> baharu dalam julat</span>
    </div>
    <div class="stat-card" style="--stat:#14532D;--stat-soft:#E7F5EA">
        <?= icon('users', 'icon-sm stat-icon') ?>
        <span class="stat-label">Pelawat manusia</span>
        <strong class="stat-value"><?= number_format((int) $summary['humans']) ?></strong>
        <span class="stat-note"><?= number_format((int) $summary['bots']) ?> bot</span>
    </div>
    <div class="stat-card" style="--stat:#B45309;--stat-soft:#FEF3C7">
        <?= icon('heart', 'icon-sm stat-icon') ?>
        <span class="stat-label">Satu halaman sahaja</span>
        <strong class="stat-value"><?= number_format($singlePageCount) ?></strong>
        <span class="stat-note"><?= (int) $summary['uniques'] > 0 ? number_format(($singlePageCount / (int) $summary['uniques']) * 100, 1) . '% pelawat' : '—' ?></span>
    </div>
    <div class="stat-card" style="--stat:#7C3AED;--stat-soft:#EDE9FE">
        <?= icon('calendar', 'icon-sm stat-icon') ?>
        <span class="stat-label">Hari ini</span>
        <strong class="stat-value"><?= number_format((int) $todaySummary['views']) ?></strong>
        <span class="stat-note"><?= number_format((int) $todaySummary['uniques']) ?> pelawat unik</span>
    </div>
    <div class="stat-card" style="--stat:#0F766E;--stat-soft:#D1FAE5">
        <?= icon('link', 'icon-sm stat-icon') ?>
        <span class="stat-label">IP unik</span>
        <strong class="stat-value"><?= number_format((int) $summary['unique_ips']) ?></strong>
        <span class="stat-note">Dalam julat terpilih</span>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><div><h2>Trend harian</h2><p>Paparan halaman dan pelawat unik mengikut hari.</p></div></div>
        <div class="card-body">
            <div style="display:flex;flex-direction:column;gap:6px">
                <?php foreach ($trend as $row): ?>
                    <?php $width = max(2, ($row['views'] / $maxTrend) * 100); ?>
                    <div style="display:grid;grid-template-columns:84px 1fr 70px;gap:8px;align-items:center;font-size:12px">
                        <span style="color:var(--muted)"><?= e(date('d M', strtotime($row['date']))) ?></span>
                        <div style="height:10px;background:#F1E9DE;border-radius:999px;overflow:hidden">
                            <div style="width:<?= number_format($width, 1) ?>%;height:100%;background:linear-gradient(90deg,#C2410C,#F97316)"></div>
                        </div>
                        <span style="text-align:right;color:var(--muted)"><?= number_format($row['views']) ?> / <?= number_format($row['uniques']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <p style="margin:10px 0 0;color:var(--muted);font-size:12px">Format: paparan / pelawat unik.</p>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div><h2>Peranti</h2><p>Taburan pengunjung mengikut jenis peranti.</p></div></div>
        <div class="card-body">
            <?php
            $maxDevice = max(1, ...array_map(fn ($d) => (int) $d['views'], $devices ?: [['views' => 1]]));
            ?>
            <div class="bar-list">
                <?php foreach ($devices as $d): ?>
                    <div class="bar-item">
                        <span><?= e($d['device_type']) ?></span>
                        <div class="bar-track"><div class="bar-fill" style="width: <?= max(2, ((int) $d['views'] / $maxDevice) * 100) ?>%; background:#C2410C"></div></div>
                        <span><?= number_format((int) $d['views']) ?></span>
                    </div>
                <?php endforeach; ?>
                <?php if (!$devices): ?><p style="color:var(--muted)">Tiada data.</p><?php endif; ?>
            </div>
            <h3 style="margin:14px 0 6px;font-size:13px">Pelayar</h3>
            <div class="bar-list">
                <?php
                $maxBrowser = max(1, ...array_map(fn ($b) => (int) $b['views'], $browsers ?: [['views' => 1]]));
                ?>
                <?php foreach (array_slice($browsers, 0, 8) as $b): ?>
                    <div class="bar-item">
                        <span><?= e($b['browser']) ?></span>
                        <div class="bar-track"><div class="bar-fill" style="width: <?= max(2, ((int) $b['views'] / $maxBrowser) * 100) ?>%; background:#0369A1"></div></div>
                        <span><?= number_format((int) $b['views']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
            <h3 style="margin:14px 0 6px;font-size:13px">Sistem operasi</h3>
            <div class="bar-list">
                <?php
                $maxOs = max(1, ...array_map(fn ($o) => (int) $o['views'], $oses ?: [['views' => 1]]));
                ?>
                <?php foreach (array_slice($oses, 0, 8) as $o): ?>
                    <div class="bar-item">
                        <span><?= e($o['os']) ?></span>
                        <div class="bar-track"><div class="bar-fill" style="width: <?= max(2, ((int) $o['views'] / $maxOs) * 100) ?>%; background:#14532D"></div></div>
                        <span><?= number_format((int) $o['views']) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><div><h2>Halaman paling dilihat</h2><p>15 halaman teratas dalam julat.</p></div></div>
        <div class="card-body" style="padding-top:6px">
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Halaman</th><th>Paparan</th><th>Unik</th></tr></thead>
                    <tbody>
                    <?php foreach ($topPages as $p): ?>
                        <tr>
                            <td>
                                <strong><?= e($p['path']) ?></strong>
                                <?php if ($p['page_title'] !== ''): ?><small style="display:block;color:var(--muted)"><?= e($p['page_title']) ?></small><?php endif; ?>
                            </td>
                            <td><?= number_format((int) $p['views']) ?></td>
                            <td><?= number_format((int) $p['uniques']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$topPages): ?><tr><td colspan="3" style="color:var(--muted)">Tiada data.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div><h2>Sumber trafik</h2><p>Referrer luaran yang membawa pelawat.</p></div></div>
        <div class="card-body" style="padding-top:6px">
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Sumber</th><th>Paparan</th><th>Unik</th></tr></thead>
                    <tbody>
                    <?php foreach ($topReferrers as $r): ?>
                        <tr>
                            <td style="max-width:360px;word-break:break-all"><?= e(mb_substr($r['referrer'], 0, 90)) ?></td>
                            <td><?= number_format((int) $r['views']) ?></td>
                            <td><?= number_format((int) $r['uniques']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$topReferrers): ?><tr><td colspan="3" style="color:var(--muted)">Tiada referrer luaran.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="grid-2">
    <div class="card">
        <div class="card-head"><div><h2>Negara</h2><p>Taburan pelawat mengikut negara (header Cloudflare).</p></div></div>
        <div class="card-body" style="padding-top:6px">
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Negara</th><th>Paparan</th><th>Unik</th></tr></thead>
                    <tbody>
                    <?php foreach ($topCountries as $c): ?>
                        <tr>
                            <td><?= e($c['country'] === '??' ? 'Tidak diketahui' : $c['country']) ?></td>
                            <td><?= number_format((int) $c['views']) ?></td>
                            <td><?= number_format((int) $c['uniques']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$topCountries): ?><tr><td colspan="3" style="color:var(--muted)">Tiada data.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-head"><div><h2>Resepi paling dilihat</h2><p>Berdasarkan paparan halaman resepi.</p></div></div>
        <div class="card-body" style="padding-top:6px">
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Resepi</th><th>Paparan</th><th>Unik</th></tr></thead>
                    <tbody>
                    <?php foreach ($topRecipes as $r): ?>
                        <tr>
                            <td>
                                <strong><?= e($r['page_title'] !== '' ? $r['page_title'] : $r['path']) ?></strong>
                                <small style="display:block;color:var(--muted)"><?= e($r['path']) ?></small>
                            </td>
                            <td><?= number_format((int) $r['views']) ?></td>
                            <td><?= number_format((int) $r['uniques']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$topRecipes): ?><tr><td colspan="3" style="color:var(--muted)">Tiada data.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <div><h2>Lawatan terkini</h2><p><?= number_format($totalRecent) ?> rekod dalam julat terpilih.</p></div>
    </div>
    <div class="card-body" style="padding-top:6px">
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Masa</th><th>Pelawat</th><th>Halaman</th><th>Peranti</th><th>Negara</th><th>Referrer</th></tr></thead>
                <tbody>
                <?php foreach ($recentVisits as $v): ?>
                    <tr>
                        <td class="nowrap"><?= e(format_date($v['created_at'], true)) ?></td>
                        <td>
                            <strong><?= e(substr((string) $v['visitor_id'], 0, 8)) ?>…</strong>
                            <small style="display:block;color:var(--muted)"><?= e($v['ip']) ?></small>
                        </td>
                        <td>
                            <strong><?= e($v['path']) ?></strong>
                            <?php if ($v['page_title'] !== ''): ?><small style="display:block;color:var(--muted)"><?= e($v['page_title']) ?></small><?php endif; ?>
                        </td>
                        <td><?= e($v['device_type']) ?><small style="display:block;color:var(--muted)"><?= e($v['browser']) ?> · <?= e($v['os']) ?></small></td>
                        <td><?= e($v['country'] !== '' ? $v['country'] : '—') ?></td>
                        <td style="max-width:220px;word-break:break-all"><?= e($v['referrer'] !== '' ? mb_substr($v['referrer'], 0, 60) : '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$recentVisits): ?><tr><td colspan="6" style="color:var(--muted)">Tiada lawatan.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div style="display:flex;gap:8px;justify-content:center;margin-top:12px;flex-wrap:wrap">
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php
                    $qs = $_GET;
                    $qs['page'] = $i;
                    $link = '?' . http_build_query($qs);
                    ?>
                    <a href="<?= e($link) ?>" class="btn btn-ghost btn-sm<?= $i === $page ? ' is-active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
