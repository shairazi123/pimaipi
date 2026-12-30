<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once APP_ROOT . '/includes/icons.php';

if (is_logged_in()) {
    redirect('admin/index.php');
}

$error = '';
$username = '';
$ip = client_ip();

if (is_post()) {
    require_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    $wait = login_throttle_remaining($ip);

    if ($wait > 0) {
        $error = 'Terlalu banyak percubaan. Sila cuba lagi dalam ' . max(1, (int) ceil($wait / 60)) . ' minit.';
        $username = '';
    } elseif ($username === '' || $password === '') {
        $error = 'Sila masukkan nama pengguna dan kata laluan.';
    } else {
        $stmt = db()->prepare('SELECT * FROM admins WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$username, $username]);
        $admin = $stmt->fetch();

        // Hash tiruan: pastikan masa tindak balas sama walaupun akaun tidak wujud.
        $hash  = $admin ? (string) $admin['password_hash'] : '$2y$12$KY5Ozjihmnv2QYlV./h/Y.RBG7IIw.WAxseTqsmO49yQv5F4ckG8S';
        $valid = password_verify($password, $hash);

        if ($admin && $valid) {
            login_throttle_reset($ip);
            login_admin($admin);
            $target = (string) ($_SESSION['redirect_after_login'] ?? '');
            unset($_SESSION['redirect_after_login']);
            if (!str_starts_with($target, '/admin')) {
                $target = 'admin/index.php';
            }
            flash('success', 'Selamat kembali, ' . ($admin['name'] ?: $admin['username']) . '.');
            redirect($target);
        }

        login_throttle_fail($ip);
        login_throttle_gc();

        $remaining = login_throttle_remaining($ip);
        $error = $remaining > 0
            ? 'Terlalu banyak percubaan. Sila cuba lagi dalam ' . max(1, (int) ceil($remaining / 60)) . ' minit.'
            : 'Nama pengguna atau kata laluan tidak betul.';
        usleep(random_int(300000, 700000));
    }
}
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Log Masuk — <?= e(setting('site_name', 'Pimaipi Resepi')) ?> Admin</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="icon" type="image/svg+xml" href="<?= asset('assets/img/logo.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('admin/assets/admin.css') ?>">
</head>
<body class="login-body">
<div class="login-art">
    <div class="login-art-brand">
        <img src="<?= asset('assets/img/logo.svg') ?>" alt="">
        <span>
            <strong>Pimaipi</strong>
            <small>Resepi</small>
        </span>
    </div>
    <div class="login-art-copy">
        <h1>Dapur yang<br>sentiasa bergerak.</h1>
        <p>Urus resepi, semak ulasan dan biarkan AI membantu anda menerbitkan resepi baharu setiap hari — semuanya dari satu tempat.</p>
    </div>
    <p class="login-art-foot">&copy; <?= date('Y') ?> <?= e(setting('site_name', 'Pimaipi Resepi')) ?>. Dibina untuk editor, bukan robot.</p>
</div>

<main class="login-panel">
    <div class="login-card">
        <h2>Log masuk</h2>
        <p>Masukkan butiran akaun admin anda.</p>

        <?php if ($error !== ''): ?>
            <div class="flash flash--error">
                <?= icon('alert', 'icon-sm') ?>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= url('admin/login.php') ?>" class="form-stack">
            <?= csrf_field() ?>
            <div class="field">
                <label for="username">Nama pengguna atau e-mel</label>
                <input type="text" id="username" name="username" value="<?= e($username) ?>" required autofocus autocomplete="username" placeholder="admin">
            </div>
            <div class="field">
                <label for="password">Kata laluan</label>
                <input type="password" id="password" name="password" required autocomplete="current-password" placeholder="••••••••">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Log masuk <?= icon('arrow', 'icon-sm') ?></button>
        </form>

        <p class="login-note">Lupa kata laluan? Hubungi pentadbir pelayan untuk set semula melalui pangkalan data.</p>
    </div>
</main>
</body>
</html>
