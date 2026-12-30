<?php
require_once __DIR__ . '/includes/bootstrap.php';

$adminActive = 'settings';
$adminTitle = 'Tetapan';
$adminSubtitle = 'Maklumat laman, sosial dan pilihan paparan.';

if (is_post()) {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save') {
        $siteName = trim((string) ($_POST['site_name'] ?? ''));
        $siteEmail = trim((string) ($_POST['site_email'] ?? ''));
        $siteUrl = rtrim(trim((string) ($_POST['site_url'] ?? '')), '/');

        if ($siteName === '') {
            flash('error', 'Nama laman diperlukan.');
            redirect('admin/settings.php');
        }
        if ($siteEmail !== '' && !filter_var($siteEmail, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Alamat e-mel laman tidak sah.');
            redirect('admin/settings.php');
        }
        if ($siteUrl !== '' && !filter_var($siteUrl, FILTER_VALIDATE_URL)) {
            flash('error', 'URL laman tidak sah. Contoh: https://pimaipi.my');
            redirect('admin/settings.php');
        }

        $socials = ['social_facebook', 'social_instagram', 'social_tiktok', 'social_youtube'];
        foreach ($socials as $key) {
            $value = trim((string) ($_POST[$key] ?? ''));
            if ($value !== '' && !preg_match('~^https?://~i', $value)) {
                flash('error', 'Pautan sosial mesti bermula dengan http:// atau https://.');
                redirect('admin/settings.php');
            }
            set_setting($key, $value);
        }

        set_setting('site_name', $siteName);
        set_setting('site_tagline', trim((string) ($_POST['site_tagline'] ?? '')));
        set_setting('site_description', trim((string) ($_POST['site_description'] ?? '')));
        set_setting('site_url', $siteUrl !== '' ? $siteUrl : 'https://pimaipi.my');
        set_setting('site_email', $siteEmail);
        set_setting('site_phone', trim((string) ($_POST['site_phone'] ?? '')));
        set_setting('footer_note', trim((string) ($_POST['footer_note'] ?? '')));

        // --- Google SEO ---
        $gaId = trim((string) ($_POST['google_analytics_id'] ?? ''));
        $gtmId = trim((string) ($_POST['google_tag_manager_id'] ?? ''));
        $gsv = trim((string) ($_POST['google_site_verification'] ?? ''));

        if ($gaId !== '' && !preg_match('~^G-[A-Z0-9]+$~i', $gaId)) {
            flash('error', 'ID Google Analytics (GA4) tidak sah. Format: G-XXXXXXXXXX.');
            redirect('admin/settings.php');
        }
        if ($gtmId !== '' && !preg_match('~^GTM-[A-Z0-9]+$~i', $gtmId)) {
            flash('error', 'ID Google Tag Manager tidak sah. Format: GTM-XXXXXX.');
            redirect('admin/settings.php');
        }

        set_setting('google_analytics_id', $gaId);
        set_setting('google_tag_manager_id', $gtmId);
        set_setting('google_site_verification', $gsv);

        $ytjtUrl = trim((string) ($_POST['ytjt_url'] ?? ''));
        if ($ytjtUrl !== '' && !preg_match('~^https?://~i', $ytjtUrl)) {
            flash('error', 'Pautan butang YTJT mesti bermula dengan http:// atau https://.');
            redirect('admin/settings.php');
        }
        set_setting('ytjt_url', $ytjtUrl !== '' ? $ytjtUrl : 'https://ytjt.my');

        $ytjtDelay = (int) ($_POST['ytjt_delay_seconds'] ?? 10);
        if ($ytjtDelay < 0) {
            $ytjtDelay = 0;
        }
        if ($ytjtDelay > 300) {
            $ytjtDelay = 300;
        }
        set_setting('ytjt_delay_seconds', (string) $ytjtDelay);

        set_setting('ytjt_ads_enabled', !empty($_POST['ytjt_ads_enabled']) ? '1' : '0');
        set_setting('monetag_ads_enabled', !empty($_POST['monetag_ads_enabled']) ? '1' : '0');

        set_setting('comments_enabled', !empty($_POST['comments_enabled']) ? '1' : '0');
        set_setting('maintenance', !empty($_POST['maintenance']) ? '1' : '0');

        flash('success', 'Tetapan laman disimpan.');
        redirect('admin/settings.php');
    }
}

$dbVersion = (string) db()->query('SELECT VERSION()')->fetchColumn();
$uploadWritable = is_writable(APP_ROOT . '/uploads/recipes');
$storageWritable = is_writable(APP_ROOT . '/storage');
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="grid-2">
    <div class="stack">
        <div class="card">
            <div class="card-head">
                <div><h2>Tetapan laman</h2><p>Maklumat asas, sosial dan pilihan paparan.</p></div>
                <?= icon('filter', 'icon-sm') ?>
            </div>
            <div class="card-body">
                <form method="post" action="<?= $adminBase ?>/settings.php" class="form-stack">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save">

                    <div class="form-grid">
                        <div class="field">
                            <label for="site_name">Nama laman *</label>
                            <input type="text" id="site_name" name="site_name" required maxlength="100" value="<?= e(setting('site_name')) ?>">
                        </div>
                        <div class="field">
                            <label for="site_url">URL laman</label>
                            <input type="url" id="site_url" name="site_url" value="<?= e(setting('site_url')) ?>" placeholder="https://pimaipi.my">
                            <span class="hint">Digunakan untuk sitemap, RSS dan cron CLI.</span>
                        </div>
                    </div>

                    <div class="field">
                        <label for="site_tagline">Tagline</label>
                        <input type="text" id="site_tagline" name="site_tagline" maxlength="160" value="<?= e(setting('site_tagline')) ?>">
                    </div>

                    <div class="field">
                        <label for="site_description">Penerangan laman</label>
                        <textarea id="site_description" name="site_description" rows="4" maxlength="400" data-counter="#descCount"><?= e(setting('site_description')) ?></textarea>
                        <span class="hint"><span id="descCount">0</span> / 400 aksara — digunakan untuk meta description lalai.</span>
                    </div>

                    <div class="form-grid">
                        <div class="field">
                            <label for="site_email">E-mel</label>
                            <input type="email" id="site_email" name="site_email" value="<?= e(setting('site_email')) ?>" placeholder="hello@pimaipi.my">
                        </div>
                        <div class="field">
                            <label for="site_phone">Telefon / WhatsApp</label>
                            <input type="text" id="site_phone" name="site_phone" value="<?= e(setting('site_phone')) ?>" placeholder="+60 12-345 6789">
                        </div>
                    </div>

                    <div class="field">
                        <label for="footer_note">Nota footer</label>
                        <input type="text" id="footer_note" name="footer_note" maxlength="160" value="<?= e(setting('footer_note')) ?>">
                    </div>

                    <h3 style="font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-top:6px">Media sosial</h3>

                    <div class="form-grid">
                        <div class="field">
                            <label for="social_facebook">Facebook</label>
                            <input type="url" id="social_facebook" name="social_facebook" value="<?= e(setting('social_facebook')) ?>" placeholder="https://facebook.com/…">
                        </div>
                        <div class="field">
                            <label for="social_instagram">Instagram</label>
                            <input type="url" id="social_instagram" name="social_instagram" value="<?= e(setting('social_instagram')) ?>" placeholder="https://instagram.com/…">
                        </div>
                        <div class="field">
                            <label for="social_tiktok">TikTok</label>
                            <input type="url" id="social_tiktok" name="social_tiktok" value="<?= e(setting('social_tiktok')) ?>" placeholder="https://tiktok.com/@…">
                        </div>
                        <div class="field">
                            <label for="social_youtube">YouTube</label>
                            <input type="url" id="social_youtube" name="social_youtube" value="<?= e(setting('social_youtube')) ?>" placeholder="https://youtube.com/@…">
                        </div>
                    </div>

                    <h3 style="font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-top:6px">Google SEO</h3>

                    <div class="field">
                        <label for="google_analytics_id">ID Google Analytics (GA4)</label>
                        <input type="text" id="google_analytics_id" name="google_analytics_id" value="<?= e(setting('google_analytics_id')) ?>" placeholder="G-XXXXXXXXXX">
                        <span class="hint">Kosongkan jika tidak guna. Format bermula dengan <code>G-</code>.</span>
                    </div>

                    <div class="field">
                        <label for="google_tag_manager_id">ID Google Tag Manager</label>
                        <input type="text" id="google_tag_manager_id" name="google_tag_manager_id" value="<?= e(setting('google_tag_manager_id')) ?>" placeholder="GTM-XXXXXX">
                        <span class="hint">Kosongkan jika tidak guna. Format bermula dengan <code>GTM-</code>.</span>
                    </div>

                    <div class="field">
                        <label for="google_site_verification">Meta pengesahan Google Search Console</label>
                        <input type="text" id="google_site_verification" name="google_site_verification" value="<?= e(setting('google_site_verification')) ?>" placeholder="kod pengesahan">
                        <span class="hint">Isi nilai <code>content</code> dari tag <code>&lt;meta name=&quot;google-site-verification&quot;&gt;</code>. Kosongkan jika guna fail pengesahan.</span>
                    </div>

                    <h3 style="font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-top:6px">Kempen YTJT</h3>

                    <div class="field">
                        <label for="ytjt_url">Pautan butang YTJT</label>
                        <input type="url" id="ytjt_url" name="ytjt_url" value="<?= e(setting('ytjt_url', 'https://ytjt.my')) ?>" placeholder="https://ytjt.my">
                        <span class="hint">Butang terapung dipaparkan pada URL resepi yang mengandungi <code>&amp;id=ytjt</code>, untuk pelawat Malaysia sahaja.</span>
                    </div>

                    <div class="field">
                        <label for="ytjt_delay_seconds">Tangguh butang YTJT (saat)</label>
                        <input type="number" id="ytjt_delay_seconds" name="ytjt_delay_seconds" min="0" max="300" value="<?= e(setting('ytjt_delay_seconds', '10')) ?>" placeholder="10">
                        <span class="hint">Butang dipaparkan terus, tetapi hanya boleh diklik selepas tempoh ini. 0 = tiada tangguh. Kira detik (countdown) dipaparkan pada butang.</span>
                    </div>

                    <h3 style="font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-top:6px">Iklan Monetag</h3>

                    <div class="field">
                        <label class="checkbox-field" style="padding-top:0">
                            <input type="checkbox" name="ytjt_ads_enabled" value="1" <?= setting('ytjt_ads_enabled', '1') === '1' ? 'checked' : '' ?>>
                            Pada pautan YTJT (<code>&amp;id=ytjt</code>)
                        </label>
                        <span class="hint">Iklan dimuatkan pada halaman resepi yang mengandungi <code>&amp;id=ytjt</code> sahaja.</span>
                    </div>

                    <div class="field">
                        <label class="checkbox-field" style="padding-top:0">
                            <input type="checkbox" name="monetag_ads_enabled" value="1" <?= setting('monetag_ads_enabled', '0') === '1' ? 'checked' : '' ?>>
                            Pada halaman resepi biasa (tanpa <code>id=ytjt</code>)
                        </label>
                        <span class="hint">Iklan dimuatkan pada semua halaman resepi biasa. Halaman lain seperti utama, kategori dan carian tidak terjejas.</span>
                    </div>

                    <div class="callout callout--warm">
                        <?= icon('alert', 'icon-sm') ?>
                        <span>Kedua-dua pilihan menggunakan zon Monetag yang sama (<code>302536</code>). Perubahan berkuat kuasa serta-merta.</span>
                    </div>

                    <h3 style="font-size:12px;font-weight:800;letter-spacing:.06em;text-transform:uppercase;color:var(--muted);margin-top:6px">Pilihan laman</h3>

                    <label class="checkbox-field" style="padding-top:0">
                        <input type="checkbox" name="comments_enabled" value="1" <?= setting('comments_enabled', '1') === '1' ? 'checked' : '' ?>>
                        Benarkan ulasan pembaca
                    </label>
                    <label class="checkbox-field" style="padding-top:0">
                        <input type="checkbox" name="maintenance" value="1" <?= setting('maintenance') === '1' ? 'checked' : '' ?>>
                        Mod penyelenggaraan (tutup laman awam)
                    </label>
                    <div class="callout callout--warm">
                        <?= icon('alert', 'icon-sm') ?>
                        <span>Apabila mod penyelenggaraan dihidupkan, pelawat akan melihat mesej “Dapur kami sedang berehat”. Admin masih boleh log masuk.</span>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Simpan tetapan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-head"><div><h2>Status sistem</h2><p>Ringkasan persekitaran pelayan.</p></div></div>
            <div class="card-body" style="padding-top:4px;padding-bottom:8px">
                <div class="mini-list">
                    <div class="mini-item">
                        <span class="mini-body"><strong>PHP</strong><small><?= e(PHP_VERSION) ?></small></span>
                        <span class="mini-meta"><?= e(PHP_SAPI) ?></span>
                    </div>
                    <div class="mini-item">
                        <span class="mini-body"><strong>MySQL</strong><small><?= e($dbVersion) ?></small></span>
                    </div>
                    <div class="mini-item">
                        <span class="mini-body"><strong>Zon masa</strong><small><?= e(date_default_timezone_get()) ?></small></span>
                    </div>
                    <div class="mini-item">
                        <span class="mini-body"><strong>Folder gambar</strong><small><?= $uploadWritable ? 'Boleh ditulis' : 'Tidak boleh ditulis' ?></small></span>
                        <span class="badge badge--<?= $uploadWritable ? 'published' : 'spam' ?>"><?= $uploadWritable ? 'OK' : 'Ralat' ?></span>
                    </div>
                    <div class="mini-item">
                        <span class="mini-body"><strong>Folder simpanan</strong><small><?= $storageWritable ? 'Boleh ditulis' : 'Tidak boleh ditulis' ?></small></span>
                        <span class="badge badge--<?= $storageWritable ? 'published' : 'spam' ?>"><?= $storageWritable ? 'OK' : 'Ralat' ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>AI &amp; Automasi</h2><p>Kunci API, model dan jadual harian.</p></div></div>
            <div class="card-body">
                <p style="font-size:12.5px;line-height:1.7;color:var(--muted);margin-bottom:12px">Tetapan pembekal AI, kunci pengeposan dan jadual cron dikendalikan di halaman berasingan.</p>
                <a href="<?= $adminBase ?>/ai.php" class="btn btn-primary btn-block"><?= icon('sparkles', 'icon-sm') ?> Buka AI &amp; Automasi</a>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>Peringatan</h2></div></div>
            <div class="card-body">
                <div class="callout callout--green">
                    <?= icon('check', 'icon-sm') ?>
                    <span>Selepas menukar URL laman, kemas kini tetapan DNS/proksi dan pastikan HTTPS aktif sebelum berkongsi pautan.</span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
