<?php
$totalPublished = (int) db()->query("SELECT COUNT(*) FROM recipes WHERE status = 'published'")->fetchColumn();

$bodyClass = 'page-random';
$pageTitle = 'Resepi Rawak';
$pageDescription = 'Tak tahu nak masak apa? Tekan butang dan biar Pimaipi pilih satu resepi Melayu secara rawak untuk anda.';
?>

<section class="random-page">
    <div class="container">
        <div class="random-card">
            <span class="random-icon" aria-hidden="true"><?= icon('shuffle') ?></span>
            <p class="eyebrow">Resepi rawak</p>
            <h1>Tak tahu nak masak apa hari ini?</h1>

            <?php if ($totalPublished > 0): ?>
                <p class="random-lead">
                    Serahkan pada dapur. Satu klik, satu resepi — dipilih secara rawak daripada
                    <?= $totalPublished ?> resepi yang telah diterbitkan. Mungkin nasi, lauk, mee, kuih atau minuman.
                </p>
                <a class="btn btn-primary random-btn" href="<?= url('rawak?go=1') ?>">
                    <?= icon('shuffle', 'icon-sm') ?> Pilih resepi rawak
                </a>
                <p class="random-note">Tak berkenan? Kembali ke halaman ini dan tekan sekali lagi untuk resepi lain.</p>
            <?php else: ?>
                <p class="random-lead">
                    Koleksi resepi masih kosong buat masa ini. Sila kembali sebentar lagi — resepi baharu ditambah setiap hari.
                </p>
                <a class="btn btn-primary random-btn" href="<?= url('semua-resepi') ?>">
                    Lihat semua resepi <?= icon('arrow', 'icon-sm') ?>
                </a>
            <?php endif; ?>
        </div>

        <div class="random-links">
            <a href="<?= url('semua-resepi') ?>"><?= icon('book', 'icon-sm') ?> Semua resepi</a>
            <a href="<?= url() ?>"><?= icon('home', 'icon-sm') ?> Kembali ke utama</a>
        </div>
    </div>
</section>
