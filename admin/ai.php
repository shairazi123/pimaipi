<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once APP_ROOT . '/ai/lib.php';

$adminActive = 'ai';
$adminTitle = 'AI & Automasi';
$adminSubtitle = 'Jana dan terbitkan resepi baharu secara automatik setiap hari.';

$providers = [
    'openai'     => ['OpenAI', 'https://api.openai.com/v1', 'gpt-4.1-mini'],
    'gemini'     => ['Google Gemini', 'https://generativelanguage.googleapis.com/v1beta', 'gemini-3.8-flash'],
    'openrouter' => ['OpenRouter', 'https://openrouter.ai/api/v1', 'openai/gpt-4o-mini'],
    'groq'       => ['Groq', 'https://api.groq.com/openai/v1', 'llama-3.3-70b-versatile'],
    'deepseek'   => ['DeepSeek', 'https://api.deepseek.com/v1', 'deepseek-chat'],
    'together'   => ['Together AI', 'https://api.together.xyz/v1', 'meta-llama/Llama-3.3-70B-Instruct-Turbo'],
    'mistral'    => ['Mistral', 'https://api.mistral.ai/v1', 'mistral-small-latest'],
    'xai'        => ['xAI (Grok)', 'https://api.x.ai/v1', 'grok-4-fast'],
    'cerebras'   => ['Cerebras', 'https://api.cerebras.ai/v1', 'llama-3.3-70b'],
    'perplexity' => ['Perplexity', 'https://api.perplexity.ai', 'sonar'],
    'moonshot'   => ['Moonshot (Kimi)', 'https://api.moonshot.ai/v1', 'kimi-k2-0905-preview'],
    'qwen'       => ['Alibaba Qwen', 'https://dashscope-intl.aliyuncs.com/compatible-mode/v1', 'qwen-plus'],
    'fireworks'  => ['Fireworks AI', 'https://api.fireworks.ai/inference/v1', 'accounts/fireworks/models/llama-v3p3-70b-instruct'],
    'custom'     => ['Lain-lain (serasi OpenAI)', '', ''],
];

if (is_post()) {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save') {
        $baseUrl = rtrim(trim((string) ($_POST['ai_base_url'] ?? '')), '/');
        $model = trim((string) ($_POST['ai_model'] ?? ''));
        $provider = (string) ($_POST['ai_provider'] ?? 'openai');
        if (!isset($providers[$provider])) {
            $provider = 'custom';
        }
        // Jika Gemini dipilih tetapi Base URL masih lalai OpenAI, betulkan automatik.
        if ($provider === 'gemini' && ($baseUrl === '' || str_contains($baseUrl, 'api.openai.com'))) {
            $baseUrl = 'https://generativelanguage.googleapis.com/v1beta';
        }

        if ($baseUrl === '' || !preg_match('~^https?://~i', $baseUrl)) {
            flash('error', 'Base URL AI mesti bermula dengan http:// atau https://.');
            redirect('admin/ai.php#tetapan');
        }
        if ($model === '') {
            flash('error', 'Nama model AI diperlukan.');
            redirect('admin/ai.php#tetapan');
        }

        $imageProvider = (string) ($_POST['ai_image_provider'] ?? 'none');
        if (!in_array($imageProvider, ['none', 'pollinations', 'openai', 'gemini'], true)) {
            $imageProvider = 'none';
        }

        set_setting('ai_enabled', !empty($_POST['ai_enabled']) ? '1' : '0');
        set_setting('ai_provider', $provider);
        set_setting('ai_base_url', $baseUrl);
        set_setting('ai_model', $model);
        set_setting('ai_image_provider', $imageProvider);
        set_setting('ai_image_model', trim((string) ($_POST['ai_image_model'] ?? 'gpt-image-1')) ?: 'gpt-image-1');
        set_setting('ai_auto_publish', !empty($_POST['ai_auto_publish']) ? '1' : '0');
        set_setting('ai_focus', trim((string) ($_POST['ai_focus'] ?? '')));

        $newKey = trim((string) ($_POST['ai_api_key'] ?? ''));
        if (!empty($_POST['clear_key'])) {
            set_setting('ai_api_key', '');
        } elseif ($newKey !== '') {
            set_setting('ai_api_key', $newKey);
        }

        if (!empty($_POST['do_test'])) {
            try {
                $reply = ai_test_connection(ai_config());
                flash('success', 'Tetapan disimpan. Sambungan berjaya — jawapan model: ' . $reply);
            } catch (Throwable $e) {
                flash('error', 'Tetapan disimpan, tetapi ujian sambungan gagal: ' . $e->getMessage());
            }
        } else {
            flash('success', 'Tetapan AI disimpan.');
        }
        redirect('admin/ai.php#tetapan');
    }

    if ($action === 'generate') {
        try {
            $result = ai_generate_recipe([
                'type'     => 'test',
                'force'    => true,
                'draft'    => !empty($_POST['draft']),
                'no_image' => !empty($_POST['no_image']),
                'keyword'  => trim((string) ($_POST['keyword'] ?? '')),
            ]);
            flash('success', $result['message'] . ' Lihat di senarai resepi AI di bawah.');
        } catch (Throwable $e) {
            flash('error', $e->getMessage());
        }
        redirect('admin/ai.php#jana');
    }

    if ($action === 'regenerate_key') {
        set_setting('ai_post_key', bin2hex(random_bytes(24)));
        flash('success', 'Kunci API baharu dijana. Kemas kini ejen AI anda dengan kunci ini.');
        redirect('admin/ai.php#kunci');
    }

    if ($action === 'clear_logs') {
        db()->exec('DELETE FROM ai_logs');
        flash('success', 'Log AI dikosongkan.');
        redirect('admin/ai.php#log');
    }

    redirect('admin/ai.php');
}

$cfg = ai_config();
$postKey = $cfg['post_key'];
$keyTail = $cfg['api_key'] !== '' ? mb_substr($cfg['api_key'], -4) : '';
$hasKey = $cfg['api_key'] !== '';
$lastRun = setting('ai_last_run');
$aiRecipeCount = (int) db()->query("SELECT COUNT(*) FROM recipes WHERE source = 'ai'")->fetchColumn();
$aiToday = (int) db()->query("SELECT COUNT(*) FROM recipes WHERE source = 'ai' AND DATE(created_at) = CURDATE()")->fetchColumn();
$logs = db()->query('SELECT * FROM ai_logs ORDER BY created_at DESC LIMIT 40')->fetchAll();
$aiRecipes = db()->query("SELECT id, title, slug, status, image, ai_model, created_at FROM recipes WHERE source = 'ai' ORDER BY created_at DESC LIMIT 8")->fetchAll();

$currentProvider = isset($providers[$cfg['provider']]) ? $cfg['provider'] : 'custom';
$settingsUrl = url('admin/settings.php');
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="stat-grid">
    <div class="stat-card" style="--stat:#14532D;--stat-soft:#E7F5EA">
        <?= icon('sparkles', 'icon-sm stat-icon') ?>
        <span class="stat-label">Automasi</span>
        <strong class="stat-value"><?= $cfg['enabled'] ? 'Aktif' : 'Mati' ?></strong>
        <span class="stat-note"><?= $cfg['auto_publish'] ? 'Terus terbit' : 'Simpan sebagai draf' ?></span>
    </div>
    <div class="stat-card" style="--stat:#C2410C;--stat-soft:#FDE6D8">
        <?= icon('book', 'icon-sm stat-icon') ?>
        <span class="stat-label">Resepi AI</span>
        <strong class="stat-value"><?= number_format($aiRecipeCount) ?></strong>
        <span class="stat-note"><?= $aiToday ?> dicipta hari ini</span>
    </div>
    <div class="stat-card" style="--stat:#0369A1;--stat-soft:#E0F2FE">
        <?= icon('clock', 'icon-sm stat-icon') ?>
        <span class="stat-label">Terakhir jana</span>
        <strong class="stat-value" style="font-size:19px"><?= $lastRun !== '' ? e(format_date($lastRun, true)) : 'Belum' ?></strong>
        <span class="stat-note"><?= $lastRun !== '' ? e(time_ago($lastRun)) : 'Jalankan buat kali pertama' ?></span>
    </div>
    <div class="stat-card" style="--stat:#B45309;--stat-soft:#FEF3C7">
        <?= icon('check', 'icon-sm stat-icon') ?>
        <span class="stat-label">Kunci API model</span>
        <strong class="stat-value" style="font-size:19px"><?= $hasKey ? 'Disimpan' : 'Tiada' ?></strong>
        <span class="stat-note"><?= $hasKey ? 'Berakhir …' . e($keyTail) : 'Masukkan kunci di bawah' ?></span>
    </div>
</div>

<?php if (!$hasKey): ?>
    <div class="callout callout--warm" style="margin-bottom:18px">
        <?= icon('alert', 'icon-sm') ?>
        <span><strong>Kunci API belum ditetapkan.</strong> Masukkan kunci pembekal AI di bahagian Tetapan AI di bawah, kemudian klik “Uji sambungan”. Tanpa kunci, penjanaan automatik tidak akan berjalan.</span>
    </div>
<?php endif; ?>

<div class="grid-2">
    <div class="stack">
        <div class="card" id="tetapan">
            <div class="card-head">
                <div><h2>Tetapan AI</h2><p>Pembekal, model dan cara penerbitan.</p></div>
                <span class="badge badge--<?= $cfg['enabled'] ? 'published' : 'draft' ?>"><?= $cfg['enabled'] ? 'Aktif' : 'Tidak aktif' ?></span>
            </div>
            <div class="card-body">
                <form method="post" action="<?= $adminBase ?>/ai.php" class="form-stack">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="save">

                    <label class="checkbox-field" style="padding-top:0">
                        <input type="checkbox" name="ai_enabled" value="1" <?= $cfg['enabled'] ? 'checked' : '' ?>>
                        Hidupkan automasi harian
                    </label>
                    <label class="checkbox-field" style="padding-top:0">
                        <input type="checkbox" name="ai_auto_publish" value="1" <?= $cfg['auto_publish'] ? 'checked' : '' ?>>
                        Terus terbitkan resepi baharu (jika tidak, simpan sebagai draf)
                    </label>

                    <div class="form-grid">
                        <div class="field">
                            <label for="aiProvider">Pembekal</label>
                            <select id="aiProvider" name="ai_provider">
                                <?php foreach ($providers as $key => [$label, $base, $model]): ?>
                                    <option value="<?= e($key) ?>" data-base="<?= e($base) ?>" data-model="<?= e($model) ?>" <?= $currentProvider === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <span class="hint">Gemini guna API natif Google. Pembekal lain guna format serasi OpenAI.</span>
                        </div>
                        <div class="field">
                            <label for="aiModel">Model</label>
                            <input type="text" id="aiModel" name="ai_model" value="<?= e($cfg['model']) ?>" required placeholder="gpt-4.1-mini" list="aiModelList">
                            <datalist id="aiModelList">
                                <option value="gemini-3.8-flash"></option>
                                <option value="gemini-3.5-flash"></option>
                                <option value="gemini-3.5-flash-lite"></option>
                                <option value="gemini-flash-latest"></option>
                                <option value="gemini-flash-lite-latest"></option>
                                <option value="gpt-4.1-mini"></option>
                                <option value="gpt-4o-mini"></option>
                                <option value="openai/gpt-4o-mini"></option>
                                <option value="llama-3.3-70b-versatile"></option>
                                <option value="deepseek-chat"></option>
                                <option value="mistral-small-latest"></option>
                                <option value="grok-4-fast"></option>
                                <option value="sonar"></option>
                                <option value="kimi-k2-0905-preview"></option>
                                <option value="qwen-plus"></option>
                            </datalist>
                        </div>
                    </div>

                    <div class="field">
                        <label for="aiBaseUrl">Base URL</label>
                        <input type="url" id="aiBaseUrl" name="ai_base_url" value="<?= e($cfg['base_url']) ?>" required placeholder="https://api.openai.com/v1">
                        <span class="hint">Contoh: <code>https://generativelanguage.googleapis.com/v1beta</code> (Gemini), <code>https://api.openai.com/v1</code>, <code>https://openrouter.ai/api/v1</code>.</span>
                    </div>

                    <div class="field">
                        <label for="aiApiKey">Kunci API pembekal</label>
                        <input type="password" id="aiApiKey" name="ai_api_key" value="" autocomplete="new-password" placeholder="<?= $hasKey ? 'Kunci disimpan ••••' . e($keyTail) . ' — biarkan kosong untuk kekalkan' : 'Masukkan kunci API di sini' ?>">
                        <span class="hint">Kunci disimpan dalam pangkalan data. Ia tidak dipaparkan semula selepas disimpan.</span>
                    </div>
                    <?php if ($hasKey): ?>
                        <label class="checkbox-field" style="padding-top:0">
                            <input type="checkbox" name="clear_key" value="1"> Padam kunci API yang disimpan
                        </label>
                    <?php endif; ?>

                    <div class="form-grid">
                        <div class="field">
                            <label for="aiImageProvider">Gambar AI</label>
                            <select id="aiImageProvider" name="ai_image_provider">
                                <option value="none" <?= $cfg['image_provider'] === 'none' ? 'selected' : '' ?>>Tiada (guna placeholder)</option>
                                <option value="pollinations" <?= $cfg['image_provider'] === 'pollinations' ? 'selected' : '' ?>>Pollinations (percuma)</option>
                                <option value="openai" <?= $cfg['image_provider'] === 'openai' ? 'selected' : '' ?>>OpenAI Images</option>
                                <option value="gemini" <?= $cfg['image_provider'] === 'gemini' ? 'selected' : '' ?>>Google Gemini Images</option>
                            </select>
                        </div>
                        <div class="field">
                            <label for="aiImageModel">Model gambar</label>
                            <input type="text" id="aiImageModel" name="ai_image_model" value="<?= e($cfg['image_model']) ?>" placeholder="gpt-image-1" list="aiImageModelList">
                            <datalist id="aiImageModelList">
                                <option value="gpt-image-1"></option>
                                <option value="gemini-3.1-flash-image"></option>
                                <option value="gemini-3.1-flash-lite-image"></option>
                                <option value="gemini-3-pro-image"></option>
                                <option value="imagen-3.0-generate-002"></option>
                            </datalist>
                            <span class="hint">OpenAI: <code>gpt-image-1</code> · Gemini: <code>gemini-3.1-flash-image</code> atau <code>imagen-3.0-generate-002</code>. Gunakan kunci API Gemini untuk pilihan Gemini.</span>
                        </div>
                    </div>

                    <div class="field">
                        <label for="aiFocus">Fokus kandungan</label>
                        <textarea id="aiFocus" name="ai_focus" rows="3" placeholder="Resepi Melayu klasik dan moden…"><?= e($cfg['focus']) ?></textarea>
                        <span class="hint">Panduan tambahan untuk AI: jenis masakan, gaya penulisan, atau tema bulan ini.</span>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Simpan tetapan</button>
                        <button type="submit" name="do_test" value="1" class="btn btn-ghost"><?= icon('send', 'icon-xs') ?> Simpan &amp; uji sambungan</button>
                        <span class="spacer"></span>
                        <a href="<?= $settingsUrl ?>" class="btn-link">Tetapan laman lain →</a>
                    </div>
                </form>
            </div>
        </div>

        <div class="card" id="jana">
            <div class="card-head">
                <div><h2>Jana resepi sekarang</h2><p>Hasilkan satu resepi baharu serta-merta.</p></div>
                <?= icon('sparkles', 'icon-sm') ?>
            </div>
            <div class="card-body">
                <form method="post" action="<?= $adminBase ?>/ai.php" class="form-stack">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="generate">
                    <div class="field">
                        <label for="keyword">Kata kunci / idea hidangan (pilihan)</label>
                        <input type="text" id="keyword" name="keyword" maxlength="120" placeholder="contoh: Rendang Tok, Laksa Sarawak, Kuih Lapis">
                        <span class="hint">Jika diisi, AI akan jana resepi berdasarkan kata kunci ini. Biarkan kosong untuk pilih rawak.</span>
                    </div>
                    <div class="form-grid">
                        <label class="checkbox-field" style="padding-top:0">
                            <input type="checkbox" name="draft" value="1"> Simpan sebagai draf
                        </label>
                        <label class="checkbox-field" style="padding-top:0">
                            <input type="checkbox" name="no_image" value="1"> Langkau gambar AI
                        </label>
                    </div>
                    <p class="hint" style="font-size:11px;color:var(--muted);line-height:1.6">Proses ini boleh mengambil masa 20–90 saat bergantung pada pembekal. Jangan tutup halaman sehingga selesai.</p>
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary" <?= $hasKey ? '' : 'disabled' ?>><?= icon('sparkles', 'icon-xs') ?> Jana sekarang</button>
                        <?php if (!$hasKey): ?><span class="hint">Masukkan kunci API terlebih dahulu.</span><?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($aiRecipes): ?>
            <div class="card">
                <div class="card-head">
                    <div><h2>Resepi AI terkini</h2><p>8 resepi terbaharu yang dijana oleh AI.</p></div>
                    <a href="<?= $adminBase ?>/recipes.php?source=ai" class="btn-link">Semua resepi AI</a>
                </div>
                <div class="card-body" style="padding-top:4px;padding-bottom:8px">
                    <div class="mini-list">
                        <?php foreach ($aiRecipes as $r): ?>
                            <div class="mini-item">
                                <img src="<?= e(img_url($r['image'])) ?>" alt="">
                                <div class="mini-body">
                                    <strong><?= e($r['title']) ?></strong>
                                    <small><?= e($r['ai_model'] ?: 'model tidak diketahui') ?> · <?= e(time_ago($r['created_at'])) ?> · <?= $r['status'] === 'published' ? 'Terbit' : 'Draf' ?></small>
                                </div>
                                <a class="mini-meta" href="<?= $adminBase ?>/recipe-form.php?id=<?= (int) $r['id'] ?>">Edit</a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="stack">
        <div class="card" id="kunci">
            <div class="card-head">
                <div><h2>Kunci API pengeposan</h2><p>Untuk ejen AI menghantar resepi ke laman.</p></div>
                <?= icon('link', 'icon-sm') ?>
            </div>
            <div class="card-body">
                <div class="key-box" style="margin-bottom:12px">
                    <input type="text" id="aiPostKey" value="<?= e($postKey) ?>" readonly onclick="this.select()">
                    <button type="button" class="btn btn-ghost btn-sm" data-copy-target="#aiPostKey">Salin</button>
                </div>
                <p class="hint" style="font-size:11px;color:var(--muted);line-height:1.6;margin-bottom:12px">Gunakan kunci ini dalam header <code>X-API-Key</code>. Jangan kongsikan di tempat awam.</p>
                <form method="post" action="<?= $adminBase ?>/ai.php" data-confirm="Jana kunci baharu? Kunci lama akan berhenti berfungsi.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="regenerate_key">
                    <button type="submit" class="btn btn-ghost btn-sm">Jana kunci baharu</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>Endpoint API</h2><p>Hantar resepi melalui JSON.</p></div></div>
            <div class="card-body">
                <div class="mini-list" style="margin-bottom:12px">
                    <div class="mini-item">
                        <span class="mini-body"><strong>URL</strong><small style="overflow-wrap:anywhere"><?= e(url('api/ai-post.php')) ?></small></span>
                    </div>
                    <div class="mini-item">
                        <span class="mini-body"><strong>Kaedah</strong><small>POST · application/json</small></span>
                    </div>
                    <div class="mini-item">
                        <span class="mini-body"><strong>Had kadar</strong><small>40 resepi sejam</small></span>
                    </div>
                </div>
                <p class="hint" style="font-size:11px;color:var(--muted);margin-bottom:6px">Contoh permintaan:</p>
                <pre class="code-block"><code>curl -X POST "<?= e(url('api/ai-post.php')) ?>" \
  -H "X-API-Key: <?= e($postKey) ?>" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Sambal Tumis Ikan Bilis",
    "category": "Lauk",
    "excerpt": "Sambal tumis pedas manis.",
    "ingredients": ["100 g ikan bilis", "10 cili kering"],
    "steps": ["Rendam cili.", "Tumis hingga pecah minyak."],
    "prep_minutes": 10,
    "cook_minutes": 15,
    "servings": 4
  }'</code><button type="button" class="copy-code">Salin</button></pre>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>Jadual automatik</h2><p>Jalankan penjana sekali sehari.</p></div></div>
            <div class="card-body">
                <div class="callout callout--dark" style="margin-bottom:12px">
                    <?= icon('clock', 'icon-sm') ?>
                    <span>Windows Task Scheduler: jalankan <strong>ai\generate.bat</strong> setiap hari pada 8:00 pagi.</span>
                </div>
                <p class="hint" style="font-size:11px;color:var(--muted);line-height:1.7;margin-bottom:8px">Atau guna baris arahan ini:</p>
                <pre class="code-block"><code>php ai/generate.php</code><button type="button" class="copy-code">Salin</button></pre>
                <p class="hint" style="font-size:11px;color:var(--muted);line-height:1.7;margin:10px 0 8px">Linux / cron:</p>
                <pre class="code-block"><code>0 8 * * * /usr/bin/php /var/www/pimaipi/ai/generate.php &gt;&gt; /var/www/pimaipi/storage/ai-cron.log 2&gt;&amp;1</code><button type="button" class="copy-code">Salin</button></pre>
                <p class="hint" style="font-size:11px;color:var(--muted);line-height:1.7;margin-top:10px">Flag pilihan: <code>--draft</code>, <code>--no-image</code>, <code>--force</code>. Folder <code>/ai/</code> disekat daripada akses web.</p>
            </div>
        </div>
    </div>
</div>

<div class="card" id="log" style="margin-top:18px">
    <div class="card-head">
        <div><h2>Log AI</h2><p>40 aktiviti terkini — penjanaan automatik, manual dan API.</p></div>
        <?php if ($logs): ?>
            <form method="post" action="<?= $adminBase ?>/ai.php" data-confirm="Kosongkan semua log AI?">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="clear_logs">
                <button type="submit" class="btn btn-ghost btn-sm">Kosongkan log</button>
            </form>
        <?php endif; ?>
    </div>
    <?php if ($logs): ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Status</th><th>Jenis</th><th>Mesej</th><th>Model</th><th>Tarikh</th></tr></thead>
                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><span class="badge badge--<?= $log['status'] === 'success' ? 'published' : 'spam' ?>"><?= $log['status'] === 'success' ? 'Berjaya' : 'Ralat' ?></span></td>
                        <td class="row-muted"><?= e($log['type']) ?></td>
                        <td style="max-width:460px">
                            <span style="font-size:12px;line-height:1.5"><?= e((string) $log['message']) ?></span>
                            <?php if (!empty($log['recipe_id'])): ?>
                                <a class="btn-link" style="font-size:11px;margin-left:4px" href="<?= $adminBase ?>/recipe-form.php?id=<?= (int) $log['recipe_id'] ?>">Buka ↗</a>
                            <?php endif; ?>
                        </td>
                        <td class="row-muted nowrap"><?= e($log['model'] ?: '—') ?></td>
                        <td class="row-muted nowrap"><?= e(format_date($log['created_at'], true)) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="empty">
            <div class="empty-icon">🤖</div>
            <h3>Belum ada log</h3>
            <p>Log akan muncul selepas penjanaan pertama dijalankan.</p>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
