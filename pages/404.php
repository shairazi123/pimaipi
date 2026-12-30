<?php
$pageTitle = 'Halaman tidak ditemui';
$pageDescription = 'Maaf, halaman yang anda cari tidak ditemui.';
$noIndex = true;
$popular = db()->query("SELECT r.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color, c.icon AS category_icon
                        FROM recipes r LEFT JOIN categories c ON c.id = r.category_id
                        WHERE r.status = 'published' ORDER BY r.views DESC LIMIT 3")->fetchAll();
?>

<section class="error-page">
    <div class="container">
        <div class="error-code">404</div>
        <h1>Halaman ini telah hilang dari dapur</h1>
        <p>Mungkin pautan sudah lama, atau resepi itu telah dipindahkan. Jom cari sesuatu yang lain untuk dimasak.</p>
        <div class="form-actions" style="justify-content:center">
            <a class="btn btn-primary" href="<?= url() ?>">Kembali ke utama</a>
            <a class="btn btn-ghost" href="<?= url('semua-resepi') ?>">Semua resepi</a>
        </div>
    </div>
</section>

<?php if ($popular): ?>
    <section class="section section--paper">
        <div class="container">
            <div class="section-head">
                <div>
                    <p class="eyebrow">Mungkin anda suka</p>
                    <h2>Resepi popular</h2>
                </div>
            </div>
            <div class="recipe-grid">
                <?php foreach ($popular as $cardRecipe): ?>
                    <?php include APP_ROOT . '/includes/recipe-card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
