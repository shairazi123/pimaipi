<?php
require_once __DIR__ . '/includes/bootstrap.php';

$adminActive = 'account';
$adminTitle = 'Akaun';
$adminSubtitle = 'Kemas kini profil dan kata laluan pentadbir.';

if (is_post()) {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'profile') {
        $username = trim((string) ($_POST['username'] ?? ''));
        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));

        if ($username === '' || !preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $username)) {
            flash('error', 'Nama pengguna mesti 3–60 aksara: huruf, nombor, titik, garis bawah atau sengkang.');
            redirect('admin/account.php');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Alamat e-mel tidak sah.');
            redirect('admin/account.php');
        }

        $stmt = $email !== ''
            ? db()->prepare('SELECT COUNT(*) FROM admins WHERE (username = ? OR email = ?) AND id <> ?')
            : db()->prepare('SELECT COUNT(*) FROM admins WHERE username = ? AND id <> ?');
        $stmt->execute($email !== '' ? [$username, $email, (int) $admin['id']] : [$username, (int) $admin['id']]);
        $clash = (int) $stmt->fetchColumn();
        if ($clash > 0) {
            flash('error', 'Nama pengguna atau e-mel itu sudah digunakan oleh akaun lain.');
            redirect('admin/account.php');
        }

        db()->prepare('UPDATE admins SET username = ?, name = ?, email = ? WHERE id = ?')
            ->execute([$username, mb_substr($name, 0, 100), $email, (int) $admin['id']]);
        $_SESSION['admin_name'] = $name !== '' ? $name : $username;
        flash('success', 'Profil dikemas kini.');
        redirect('admin/account.php');
    }

    if ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');

        if (!password_verify($current, (string) $admin['password_hash'])) {
            flash('error', 'Kata laluan semasa tidak betul.');
            redirect('admin/account.php#kata-laluan');
        }
        if (mb_strlen($new) < 8) {
            flash('error', 'Kata laluan baharu mesti sekurang-kurangnya 8 aksara.');
            redirect('admin/account.php#kata-laluan');
        }
        if ($new !== $confirm) {
            flash('error', 'Pengesahan kata laluan tidak sepadan.');
            redirect('admin/account.php#kata-laluan');
        }
        if (password_verify($new, (string) $admin['password_hash'])) {
            flash('error', 'Kata laluan baharu mesti berbeza daripada kata laluan semasa.');
            redirect('admin/account.php#kata-laluan');
        }

        db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), (int) $admin['id']]);
        session_regenerate_id(true);
        flash('success', 'Kata laluan berjaya ditukar. Sesi lain akan tamat apabila log keluar.');
        redirect('admin/account.php');
    }

    redirect('admin/account.php');
}

$stmt = db()->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
$stmt->execute([(int) $admin['id']]);
$me = $stmt->fetch() ?: $admin;
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="grid-2">
    <div class="stack">
        <div class="card">
            <div class="card-head">
                <div><h2>Profil pentadbir</h2><p>Nama yang dipaparkan dan butiran log masuk.</p></div>
                <?= icon('users', 'icon-sm') ?>
            </div>
            <div class="card-body">
                <form method="post" action="<?= $adminBase ?>/account.php" class="form-stack">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="profile">
                    <div class="form-grid">
                        <div class="field">
                            <label for="username">Nama pengguna *</label>
                            <input type="text" id="username" name="username" required minlength="3" maxlength="60" value="<?= e($me['username']) ?>" autocomplete="username">
                        </div>
                        <div class="field">
                            <label for="name">Nama paparan</label>
                            <input type="text" id="name" name="name" maxlength="100" value="<?= e($me['name']) ?>" autocomplete="name">
                        </div>
                    </div>
                    <div class="field">
                        <label for="email">E-mel</label>
                        <input type="email" id="email" name="email" maxlength="150" value="<?= e($me['email']) ?>" autocomplete="email">
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Simpan profil</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card" id="kata-laluan">
            <div class="card-head">
                <div><h2>Tukar kata laluan</h2><p>Gunakan sekurang-kurangnya 8 aksara.</p></div>
                <?= icon('filter', 'icon-sm') ?>
            </div>
            <div class="card-body">
                <form method="post" action="<?= $adminBase ?>/account.php" class="form-stack">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="password">
                    <div class="field">
                        <label for="current_password">Kata laluan semasa *</label>
                        <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
                    </div>
                    <div class="form-grid">
                        <div class="field">
                            <label for="new_password">Kata laluan baharu *</label>
                            <input type="password" id="new_password" name="new_password" required minlength="8" autocomplete="new-password">
                        </div>
                        <div class="field">
                            <label for="confirm_password">Sahkan kata laluan baharu *</label>
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="8" autocomplete="new-password">
                        </div>
                    </div>
                    <div class="callout callout--green">
                        <?= icon('check', 'icon-sm') ?>
                        <span>Gunakan frasa laluan yang unik. Jangan kongsi akaun admin dengan orang lain.</span>
                    </div>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Tukar kata laluan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-head"><div><h2>Ringkasan akaun</h2><p>Maklumat sesi semasa.</p></div></div>
            <div class="card-body" style="padding-top:4px;padding-bottom:8px">
                <div class="mini-list">
                    <div class="mini-item">
                        <span class="mini-body"><strong>Nama pengguna</strong><small>@<?= e($me['username']) ?></small></span>
                    </div>
                    <div class="mini-item">
                        <span class="mini-body"><strong>E-mel</strong><small><?= e($me['email'] ?: '—') ?></small></span>
                    </div>
                    <div class="mini-item">
                        <span class="mini-body"><strong>Log masuk terakhir</strong><small><?= $me['last_login'] ? e(format_date($me['last_login'], true)) : '—' ?></small></span>
                    </div>
                    <div class="mini-item">
                        <span class="mini-body"><strong>Akaun dicipta</strong><small><?= e(format_date($me['created_at'])) ?></small></span>
                    </div>
                    <div class="mini-item">
                        <span class="mini-body"><strong>Alamat IP</strong><small><?= e(client_ip() ?: '—') ?></small></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>Tips keselamatan</h2></div></div>
            <div class="card-body">
                <div class="callout callout--warm" style="margin-bottom:12px">
                    <?= icon('alert', 'icon-sm') ?>
                    <span>Jangan gunakan kata laluan yang sama dengan akaun lain. Gunakan kata laluan yang panjang dan unik untuk akaun admin.</span>
                </div>
                <p class="hint" style="font-size:11.5px;color:var(--muted);line-height:1.75">Jika anda terlupa kata laluan, set semula melalui pangkalan data:</p>
                <pre class="code-block"><code>UPDATE admins SET password_hash = '$2y$10$...' WHERE username = 'admin';</code><button type="button" class="copy-code">Salin</button></pre>
                <p class="hint" style="font-size:11px;color:var(--muted);line-height:1.6;margin-top:8px">Jana hash dengan <code>php -r "echo password_hash('kata-laluan-baharu', PASSWORD_DEFAULT);"</code>.</p>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>Log keluar</h2><p>Tamatkan sesi pada peranti ini.</p></div></div>
            <div class="card-body">
                <a href="<?= $adminBase ?>/logout.php" class="btn btn-danger btn-block">Log keluar sekarang</a>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
