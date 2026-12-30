<?php
$form = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];
$formError = '';

if (is_post()) {
    require_csrf();
    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        flash('success', 'Terima kasih! Mesej anda telah dihantar.');
        redirect('hubungi');
    }

    $form['name'] = trim((string) ($_POST['name'] ?? ''));
    $form['email'] = trim((string) ($_POST['email'] ?? ''));
    $form['subject'] = trim((string) ($_POST['subject'] ?? ''));
    $form['message'] = trim((string) ($_POST['message'] ?? ''));

    $lastSent = (int) ($_SESSION['last_contact'] ?? 0);
    if ($lastSent > 0 && time() - $lastSent < 30) {
        $formError = 'Sila tunggu sebentar sebelum menghantar mesej lagi.';
    } elseif ($form['name'] === '' || $form['message'] === '') {
        $formError = 'Sila isi nama dan mesej anda.';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $formError = 'Sila masukkan alamat e-mel yang sah.';
    } elseif (mb_strlen($form['message']) > 4000) {
        $formError = 'Mesej terlalu panjang. Sila ringkaskan kepada 4,000 aksara.';
    } else {
        $stmt = db()->prepare('INSERT INTO messages (name, email, subject, message, ip, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
        $stmt->execute([
            mb_substr($form['name'], 0, 100),
            mb_substr($form['email'], 0, 150),
            mb_substr($form['subject'], 0, 200),
            $form['message'],
            client_ip(),
        ]);
        $_SESSION['last_contact'] = time();
        flash('success', 'Terima kasih! Mesej anda telah dihantar. Kami akan balas secepat mungkin.');
        redirect('hubungi');
    }
}

$siteEmail = setting('site_email', 'hello@pimaipi.my');
$socials = [
    'instagram' => setting('social_instagram'),
    'facebook'  => setting('social_facebook'),
    'tiktok'    => setting('social_tiktok'),
];
?>

<section class="page-head">
    <div class="container">
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            <a href="<?= url() ?>">Utama</a><span>/</span>
            <span aria-current="page">Hubungi</span>
        </nav>
        <h1>Mari berbual.</h1>
        <p>Ada soalan tentang resepi, cadangan, atau ingin berkongsi resepi keluarga? Kami membaca setiap mesej.</p>
    </div>
</section>

<div class="container contact-layout">
    <div class="contact-card">
        <h2>Hantar mesej</h2>
        <p>Isi borang di bawah. Kami biasanya membalas dalam masa 1–2 hari bekerja.</p>

        <?php if ($formError !== ''): ?>
            <div class="flash flash--error" style="margin-bottom:16px;box-shadow:none">
                <?= icon('alert', 'icon-sm') ?><span><?= e($formError) ?></span>
            </div>
        <?php endif; ?>

        <form action="<?= url('hubungi') ?>" method="post" class="form-stack">
            <?= csrf_field() ?>
            <input type="text" name="website" value="" style="display:none" tabindex="-1" autocomplete="off" aria-hidden="true">
            <div class="form-row">
                <div class="field">
                    <label for="contactName">Nama</label>
                    <input type="text" id="contactName" name="name" required maxlength="100" value="<?= e($form['name']) ?>" placeholder="Nama penuh anda">
                </div>
                <div class="field">
                    <label for="contactEmail">E-mel</label>
                    <input type="email" id="contactEmail" name="email" required maxlength="150" value="<?= e($form['email']) ?>" placeholder="nama@email.com">
                </div>
            </div>
            <div class="field">
                <label for="contactSubject">Subjek</label>
                <input type="text" id="contactSubject" name="subject" maxlength="200" value="<?= e($form['subject']) ?>" placeholder="Contoh: Cadangan resepi kuih">
            </div>
            <div class="field">
                <label for="contactMessage">Mesej</label>
                <textarea id="contactMessage" name="message" required maxlength="4000" rows="6" placeholder="Tulis mesej anda di sini…"><?= e($form['message']) ?></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= icon('send', 'icon-sm') ?> Hantar mesej</button>
                <span style="font-size:11.5px;color:var(--muted)">Maklumat anda tidak akan dikongsi.</span>
            </div>
        </form>
    </div>

    <aside class="contact-aside">
        <h2>Atau hubungi terus</h2>
        <p>Lebih suka e-mel? Hantar kepada kami dan kami akan balas dari alamat yang sama. Untuk kerjasama media atau jenama, nyatakan “Kerjasama” dalam subjek.</p>
        <div class="contact-info">
            <div class="contact-info-item">
                <span class="ci-icon"><?= icon('mail', 'icon-sm') ?></span>
                <div>
                    <strong>E-mel</strong>
                    <a href="mailto:<?= e($siteEmail) ?>"><?= e($siteEmail) ?></a>
                </div>
            </div>
            <div class="contact-info-item">
                <span class="ci-icon"><?= icon('clock', 'icon-sm') ?></span>
                <div>
                    <strong>Masa balasan</strong>
                    <span>1–2 hari bekerja</span>
                </div>
            </div>
            <?php if (!empty($socials['instagram'])): ?>
                <div class="contact-info-item">
                    <span class="ci-icon"><?= icon('instagram', 'icon-sm') ?></span>
                    <div>
                        <strong>Instagram</strong>
                        <a href="<?= e($socials['instagram']) ?>" target="_blank" rel="noopener">Ikuti kami</a>
                    </div>
                </div>
            <?php endif; ?>
            <?php if (!empty($socials['facebook'])): ?>
                <div class="contact-info-item">
                    <span class="ci-icon"><?= icon('facebook', 'icon-sm') ?></span>
                    <div>
                        <strong>Facebook</strong>
                        <a href="<?= e($socials['facebook']) ?>" target="_blank" rel="noopener">Halaman kami</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="tips-box" style="margin-top:22px">
            <span class="tips-icon"><?= icon('sparkles', 'icon-sm') ?></span>
            <div>
                <h3>Nak hantar resepi?</h3>
                <p>Sertakan senarai bahan, langkah memasak dan sekurang-kurangnya satu gambar. Kami akan semak dan kreditkan nama anda jika diterbitkan.</p>
            </div>
        </div>
    </aside>
</div>
