<?php
$footerCategories = get_categories();
$siteEmail = setting('site_email');
$socials = [
    'facebook'  => setting('social_facebook'),
    'instagram' => setting('social_instagram'),
    'tiktok'    => setting('social_tiktok'),
    'youtube'   => setting('social_youtube'),
];
?>
</main>

<section class="footer-cta">
    <div class="container footer-cta-inner">
        <div>
            <p class="eyebrow eyebrow--light"><?= icon('sparkles', 'icon-sm') ?> Dapur yang sentiasa bergerak</p>
            <h2>Resepi baharu, setiap pagi.</h2>
            <p>Daripada nasi lemak klasik hingga kuih warisan — kami masak, uji dan kongsikan. Tiada langganan, tiada bayaran.</p>
        </div>
        <a href="<?= url('semua-resepi') ?>" class="btn btn-light">Jelajah semua resepi <?= icon('arrow', 'icon-sm') ?></a>
    </div>
</section>

<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a href="<?= url() ?>" class="brand brand--footer" aria-label="<?= e(setting('site_name', 'Pimaipi Resepi')) ?>">
                <img src="<?= asset('assets/img/logo.svg') ?>" alt="" width="46" height="46" class="brand-mark">
                <span class="brand-text">
                    <span class="brand-name">Pimaipi</span>
                    <span class="brand-sub">Resepi</span>
                </span>
            </a>
            <p><?= e(setting('site_tagline', 'Resepi Melayu autentik, segar setiap hari.')) ?></p>
            <div class="footer-socials">
                <?php foreach ($socials as $name => $link): ?>
                    <?php if ($link !== ''): ?>
                        <a href="<?= e($link) ?>" target="_blank" rel="noopener" aria-label="<?= e(ucfirst($name)) ?>"><?= icon($name, 'icon-sm') ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if ($siteEmail !== ''): ?>
                    <a href="mailto:<?= e($siteEmail) ?>" aria-label="E-mel"><?= icon('mail', 'icon-sm') ?></a>
                <?php endif; ?>
            </div>
        </div>

        <div class="footer-col">
            <h3>Jelajah</h3>
            <a href="<?= url() ?>">Utama</a>
            <a href="<?= url('semua-resepi') ?>">Semua resepi</a>
            <a href="<?= url('rawak') ?>">Resepi rawak</a>
            <a href="<?= url('tentang') ?>">Tentang Pimaipi</a>
            <a href="<?= url('hubungi') ?>">Hubungi kami</a>
            <a href="<?= url('feed.xml') ?>">RSS feed</a>
        </div>

        <div class="footer-col">
            <h3>Kategori</h3>
            <?php foreach (array_slice($footerCategories, 0, 6) as $cat): ?>
                <a href="<?= url('kategori/' . $cat['slug']) ?>"><?= e($cat['name']) ?> <small>(<?= (int) $cat['recipe_count'] ?>)</small></a>
            <?php endforeach; ?>
        </div>

        <div class="footer-col footer-col--ai">
            <h3>Dapur AI</h3>
            <p class="footer-ai-note">
                <?= icon('sparkles', 'icon-sm') ?>
                Resepi baharu dijana dengan bantuan AI berdasarkan panduan editor, kemudian disemak sebelum diterbitkan.
            </p>
            <a href="<?= url('tentang#ai') ?>" class="footer-link-arrow">Ketahui caranya <?= icon('arrow', 'icon-xs') ?></a>
            <a href="<?= url('sitemap.xml') ?>" class="footer-small-link">Peta laman</a>
        </div>
    </div>

    <div class="container footer-bottom">
        <p>&copy; <?= date('Y') ?> <?= e(setting('site_name', 'Pimaipi Resepi')) ?>. Hak cipta terpelihara.</p>
        <p class="footer-bottom-note"><?= e(setting('footer_note', 'Dibina dengan sayang di Malaysia.')) ?></p>
        <div class="footer-bottom-links">
            <a href="<?= url('tentang') ?>">Privasi & Terma</a>
            <a href="<?= url('hubungi') ?>">Hubungi</a>
        </div>
    </div>
</footer>

<button type="button" class="back-to-top" id="backToTop" aria-label="Kembali ke atas"><?= icon('arrow', 'icon-sm') ?></button>

<script src="<?= asset('assets/js/main.js') ?>" defer></script>
<?= $footerExtra ?? '' ?>
</body>
</html>
