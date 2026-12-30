<?php
require_once APP_ROOT . '/includes/icons.php';

$adminTitle = $adminTitle ?? 'Dashboard';
$adminSubtitle = $adminSubtitle ?? '';
$adminActive = $adminActive ?? 'dashboard';
$adminActions = $adminActions ?? '';
$siteName = setting('site_name', 'Pimaipi Resepi');

$pendingComments = (int) db()->query("SELECT COUNT(*) FROM comments WHERE status = 'pending'")->fetchColumn();
$unreadMessages = (int) db()->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn();
$adminName = $admin['name'] ?: $admin['username'];

$navItems = [
    ['dashboard', 'Dashboard', 'home', 'index.php'],
    ['recipes', 'Resepi', 'book', 'recipes.php'],
    ['categories', 'Kategori', 'utensils', 'categories.php'],
    ['comments', 'Ulasan', 'heart', 'comments.php', $pendingComments],
    ['messages', 'Mesej', 'mail', 'messages.php', $unreadMessages],
    ['visitors', 'Pengunjung', 'eye', 'visitors.php'],
    ['ai', 'AI & Automasi', 'sparkles', 'ai.php'],
    ['settings', 'Tetapan', 'filter', 'settings.php'],
    ['account', 'Akaun', 'users', 'account.php'],
];
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($adminTitle) ?> — <?= e($siteName) ?> Admin</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="<?= asset('assets/img/logo.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('admin/assets/admin.css') ?>">
</head>
<body class="admin-body">
<a class="skip-link" href="#adminContent">Terus ke kandungan</a>
<div class="admin-shell">
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="admin-brand">
            <a href="<?= $adminBase ?>/index.php" class="admin-brand-link">
                <img src="<?= asset('assets/img/logo.svg') ?>" alt="" width="40" height="40">
                <span>
                    <strong>Pimaipi</strong>
                    <small>Resepi Admin</small>
                </span>
            </a>
            <button type="button" class="admin-sidebar-close" id="sidebarClose" aria-label="Tutup menu"><?= icon('close') ?></button>
        </div>

        <nav class="admin-nav" aria-label="Navigasi admin">
            <p class="admin-nav-label">Ruang kerja</p>
            <?php foreach ($navItems as $item): ?>
                <?php [$key, $label, $ico, $file] = $item; ?>
                <?php if ($key === 'settings'): ?><p class="admin-nav-label" style="margin-top:14px">Sistem</p><?php endif; ?>
                <a href="<?= $adminBase ?>/<?= $file ?>" class="admin-nav-link<?= $adminActive === $key ? ' is-active' : '' ?>">
                    <?= icon($ico, 'icon-sm') ?>
                    <span><?= e($label) ?></span>
                    <?php if (!empty($item[4])): ?><b class="nav-badge"><?= (int) $item[4] ?></b><?php endif; ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="admin-sidebar-foot">
            <div class="admin-user">
                <span class="admin-avatar"><?= e(mb_substr($adminName, 0, 1)) ?></span>
                <span>
                    <strong><?= e($adminName) ?></strong>
                    <small>@<?= e($admin['username']) ?></small>
                </span>
            </div>
            <div class="admin-foot-actions">
                <a href="<?= url() ?>" target="_blank" rel="noopener"><?= icon('external', 'icon-xs') ?> Lihat laman</a>
                <a href="<?= $adminBase ?>/logout.php"><?= icon('close', 'icon-xs') ?> Log keluar</a>
            </div>
        </div>
    </aside>

    <div class="admin-backdrop" id="sidebarBackdrop" hidden></div>

    <div class="admin-main">
        <header class="admin-topbar">
            <button type="button" class="admin-menu-btn" id="sidebarOpen" aria-label="Buka menu"><?= icon('menu') ?></button>
            <div class="admin-topbar-title">
                <h1><?= e($adminTitle) ?></h1>
                <?php if ($adminSubtitle !== ''): ?><p><?= e($adminSubtitle) ?></p><?php endif; ?>
            </div>
            <div class="admin-topbar-actions">
                <?= $adminActions ?>
                <a href="<?= url() ?>" class="btn btn-ghost btn-sm" target="_blank" rel="noopener"><?= icon('external', 'icon-xs') ?> Laman</a>
                <a href="<?= $adminBase ?>/recipe-form.php" class="btn btn-primary btn-sm"><?= icon('plus', 'icon-xs') ?> Resepi</a>
            </div>
        </header>

        <div class="admin-content" id="adminContent">
            <?php foreach (get_flashes() as $flash): ?>
                <div class="flash flash--<?= e($flash['type']) ?>">
                    <?= icon($flash['type'] === 'success' ? 'check' : 'alert', 'icon-sm') ?>
                    <span><?= e($flash['message']) ?></span>
                </div>
            <?php endforeach; ?>
