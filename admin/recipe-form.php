<?php
require_once __DIR__ . '/includes/bootstrap.php';

$adminActive = 'recipes';
$id = (int) ($_GET['id'] ?? 0);
$isEdit = $id > 0;
$adminTitle = $isEdit ? 'Sunting resepi' : 'Resepi baharu';
$adminSubtitle = $isEdit ? 'Kemas kini kandungan dan butiran resepi.' : 'Isi maklumat asas, bahan dan langkah memasak.';

$categories = get_categories(false);
$errors = [];

$recipe = [
    'id' => 0,
    'category_id' => '',
    'title' => '',
    'slug' => '',
    'excerpt' => '',
    'description' => '',
    'image' => '',
    'image_credit' => '',
    'video_url' => '',
    'prep_minutes' => 15,
    'cook_minutes' => 30,
    'servings' => 4,
    'difficulty' => 'Mudah',
    'cuisine' => 'Melayu',
    'ingredients' => '[]',
    'steps' => '[]',
    'tips' => '',
    'tags' => '',
    'calories' => '',
    'is_featured' => 0,
    'status' => 'published',
    'source' => 'manual',
    'meta_title' => '',
    'meta_description' => '',
    'published_at' => date('Y-m-d H:i:s'),
];

if ($isEdit) {
    $stmt = db()->prepare('SELECT * FROM recipes WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        flash('error', 'Resepi tidak ditemui.');
        redirect('admin/recipes.php');
    }
    $recipe = $found;
}

if (is_post()) {
    require_csrf();
    $id = (int) ($_POST['id'] ?? 0);
    $isEdit = $id > 0;

    $recipe['id'] = $id;
    $recipe['title'] = trim((string) ($_POST['title'] ?? ''));
    $recipe['slug'] = trim((string) ($_POST['slug'] ?? ''));
    $recipe['category_id'] = (int) ($_POST['category_id'] ?? 0);
    $recipe['excerpt'] = trim((string) ($_POST['excerpt'] ?? ''));
    $recipe['description'] = trim((string) ($_POST['description'] ?? ''));
    $recipe['image_credit'] = trim((string) ($_POST['image_credit'] ?? ''));
    $recipe['video_url'] = trim((string) ($_POST['video_url'] ?? ''));
    $recipe['prep_minutes'] = (int) ($_POST['prep_minutes'] ?? 0);
    $recipe['cook_minutes'] = (int) ($_POST['cook_minutes'] ?? 0);
    $recipe['servings'] = (int) ($_POST['servings'] ?? 1);
    $recipe['difficulty'] = (string) ($_POST['difficulty'] ?? 'Mudah');
    $recipe['cuisine'] = trim((string) ($_POST['cuisine'] ?? 'Melayu'));
    $recipe['tips'] = trim((string) ($_POST['tips'] ?? ''));
    $recipe['tags'] = trim((string) ($_POST['tags'] ?? ''));
    $recipe['calories'] = trim((string) ($_POST['calories'] ?? ''));
    $recipe['is_featured'] = !empty($_POST['is_featured']) ? 1 : 0;
    $recipe['status'] = ($_POST['status'] ?? 'published') === 'draft' ? 'draft' : 'published';
    $recipe['source'] = in_array(($_POST['source'] ?? 'manual'), ['manual', 'ai'], true) ? $_POST['source'] : 'manual';
    $recipe['meta_title'] = trim((string) ($_POST['meta_title'] ?? ''));
    $recipe['meta_description'] = trim((string) ($_POST['meta_description'] ?? ''));
    $publishedInput = trim((string) ($_POST['published_at'] ?? ''));
    $recipe['published_at'] = $publishedInput !== '' ? date('Y-m-d H:i:s', strtotime($publishedInput)) : date('Y-m-d H:i:s');

    $ingredientsRaw = (string) ($_POST['ingredients'] ?? '');
    $ingredients = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $ingredientsRaw) ?: []), fn ($v) => $v !== ''));

    $stepsRaw = (string) ($_POST['steps'] ?? '');
    $steps = [];
    foreach (preg_split('/\r\n|\r|\n/', $stepsRaw) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if (str_contains($line, '::')) {
            [$stepTitle, $stepText] = array_map('trim', explode('::', $line, 2));
            $steps[] = ['title' => $stepTitle, 'text' => $stepText];
        } else {
            $steps[] = $line;
        }
    }
    $recipe['ingredients'] = json_encode($ingredients, JSON_UNESCAPED_UNICODE);
    $recipe['steps'] = json_encode($steps, JSON_UNESCAPED_UNICODE);

    $currentImage = (string) ($_POST['current_image'] ?? '');
    $newImage = $currentImage;
    if (!empty($_POST['remove_image'])) {
        $newImage = '';
    }
    if (isset($_FILES['image']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        if (($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $errors[] = 'Gambar gagal dimuat naik. Sila cuba fail lain.';
        } else {
            $uploaded = upload_image($_FILES['image']);
            if ($uploaded === null) {
                $errors[] = 'Fail gambar tidak sah. Guna JPG, PNG atau WebP (maksimum 15MB).';
            } else {
                $newImage = $uploaded;
                if ($currentImage !== '' && $currentImage !== $newImage) {
                    $oldPath = APP_ROOT . '/uploads/recipes/' . basename($currentImage);
                    if (is_file($oldPath)) @unlink($oldPath);
                }
            }
        }
    }
    $recipe['image'] = $newImage;

    if ($recipe['title'] === '') {
        $errors[] = 'Tajuk resepi diperlukan.';
    }
    if ($ingredients === []) {
        $errors[] = 'Sekurang-kurangnya satu bahan diperlukan.';
    }
    if ($steps === []) {
        $errors[] = 'Sekurang-kurangnya satu langkah memasak diperlukan.';
    }

    if ($errors === []) {
        try {
            $savedId = save_recipe([
                'title'            => $recipe['title'],
                'slug'             => $recipe['slug'],
                'category_id'      => $recipe['category_id'] ?: null,
                'excerpt'          => $recipe['excerpt'],
                'description'      => $recipe['description'],
                'image'            => $recipe['image'],
                'image_credit'     => $recipe['image_credit'],
                'video_url'        => $recipe['video_url'],
                'prep_minutes'     => $recipe['prep_minutes'],
                'cook_minutes'     => $recipe['cook_minutes'],
                'servings'         => $recipe['servings'],
                'difficulty'       => $recipe['difficulty'],
                'cuisine'          => $recipe['cuisine'],
                'ingredients'      => $ingredients,
                'steps'            => $steps,
                'tips'             => $recipe['tips'],
                'tags'             => $recipe['tags'],
                'calories'         => $recipe['calories'],
                'is_featured'      => $recipe['is_featured'],
                'status'           => $recipe['status'],
                'ai_model'         => (string) ($recipe['ai_model'] ?? ''),
                'meta_title'       => $recipe['meta_title'],
                'meta_description' => $recipe['meta_description'],
                'published_at'     => $recipe['published_at'],
            ], $recipe['source'] ?? 'manual', $isEdit ? $id : null);

            flash('success', $isEdit ? 'Resepi berjaya dikemas kini.' : 'Resepi baharu berjaya disimpan.');
            redirect('admin/recipe-form.php?id=' . $savedId);
        } catch (InvalidArgumentException $e) {
            $errors[] = $e->getMessage();
        } catch (Throwable $e) {
            error_log('Recipe save failed: ' . $e->getMessage());
            $errors[] = 'Ralat semasa menyimpan resepi. Sila cuba lagi.';
        }
    }
}

$ingredientsText = implode("\n", recipe_ingredients($recipe));
$stepsLines = [];
foreach (recipe_steps($recipe) as $step) {
    $stepsLines[] = $step['title'] !== '' ? $step['title'] . ' :: ' . $step['text'] : $step['text'];
}
$stepsText = implode("\n", $stepsLines);
$imagePreview = recipe_img($recipe);
$publishedValue = !empty($recipe['published_at']) ? date('Y-m-d\TH:i', strtotime((string) $recipe['published_at'])) : date('Y-m-d\TH:i');
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<?php if ($errors): ?>
    <div class="flash flash--error">
        <?= icon('alert', 'icon-sm') ?>
        <div>
            <strong>Sila betulkan perkara berikut:</strong>
            <ul style="margin-top:4px;padding-left:16px;list-style:disc">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<form method="post" action="<?= $adminBase ?>/recipe-form.php<?= $isEdit ? '?id=' . $id : '' ?>" enctype="multipart/form-data" class="grid-2">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="current_image" value="<?= e($recipe['image']) ?>">
    <input type="hidden" name="source" value="<?= e($recipe['source'] ?? 'manual') ?>">

    <div class="stack">
        <div class="card">
            <div class="card-head"><div><h2>Maklumat asas</h2><p>Judul dan penerangan yang dilihat pembaca.</p></div></div>
            <div class="card-body form-stack">
                <div class="field">
                    <label for="title">Tajuk resepi *</label>
                    <input type="text" id="title" name="title" value="<?= e($recipe['title']) ?>" required maxlength="200" placeholder="Contoh: Nasi Lemak Pandan">
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="slug">Slug URL</label>
                        <input type="text" id="slug" name="slug" value="<?= e($recipe['slug']) ?>" maxlength="220" placeholder="nasi-lemak-pandan">
                        <span class="hint">Biarkan kosong untuk dijana automatik daripada tajuk.</span>
                    </div>
                    <div class="field">
                        <label for="category_id">Kategori</label>
                        <select id="category_id" name="category_id">
                            <option value="">— Tiada kategori —</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>" <?= (int) $recipe['category_id'] === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['icon'] . ' ' . $cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="field">
                    <label for="excerpt">Ringkasan</label>
                    <textarea id="excerpt" name="excerpt" rows="2" maxlength="500" placeholder="Dua ayat yang membuat pembaca ingin mencuba…"><?= e($recipe['excerpt']) ?></textarea>
                </div>
                <div class="field">
                    <label for="description">Penerangan penuh</label>
                    <textarea id="description" name="description" rows="6" placeholder="Ceritakan asal usul, rasa dan apa yang istimewa tentang resepi ini."><?= e($recipe['description']) ?></textarea>
                    <span class="hint">Baris kosong akan dijadikan perenggan baharu.</span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>Bahan & langkah</h2><p>Satu baris untuk satu bahan / langkah.</p></div></div>
            <div class="card-body form-stack">
                <div class="field">
                    <label for="ingredients">Bahan-bahan *</label>
                    <textarea id="ingredients" name="ingredients" rows="10" placeholder="3 cawan beras&#10;400 ml santan&#10;4 helai daun pandan"><?= e($ingredientsText) ?></textarea>
                    <span class="hint">Satu bahan setiap baris. Sertakan sukatan (gram, ml, sudu).</span>
                </div>
                <div class="field">
                    <label for="steps">Langkah memasak *</label>
                    <textarea id="steps" name="steps" rows="12" placeholder="Cuci beras tiga kali.&#10;Panaskan santan bersama pandan.&#10;Masak nasi seperti biasa."><?= e($stepsText) ?></textarea>
                    <span class="hint">Satu langkah setiap baris. Untuk tajuk langkah, guna format: <code>Tajuk :: Penerangan langkah</code>.</span>
                </div>
                <div class="field">
                    <label for="tips">Tip dapur</label>
                    <textarea id="tips" name="tips" rows="4" placeholder="Satu tip setiap baris…"><?= e($recipe['tips']) ?></textarea>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>SEO & metadata</h2><p>Untuk enjin carian dan perkongsian sosial.</p></div></div>
            <div class="card-body form-stack">
                <div class="field">
                    <label for="meta_title">Meta title</label>
                    <input type="text" id="meta_title" name="meta_title" value="<?= e($recipe['meta_title']) ?>" maxlength="200" placeholder="Kosongkan untuk guna tajuk resepi">
                </div>
                <div class="field">
                    <label for="meta_description">Meta description</label>
                    <textarea id="meta_description" name="meta_description" rows="3" maxlength="300" placeholder="Kosongkan untuk guna ringkasan resepi"><?= e($recipe['meta_description']) ?></textarea>
                </div>
                <div class="field">
                    <label for="tags">Tag</label>
                    <input type="text" id="tags" name="tags" value="<?= e($recipe['tags']) ?>" maxlength="255" placeholder="nasi lemak, sarapan, sambal">
                    <span class="hint">Pisahkan dengan koma.</span>
                </div>
            </div>
        </div>
    </div>

    <div class="stack">
        <div class="card">
            <div class="card-head"><div><h2>Terbitkan</h2></div></div>
            <div class="card-body form-stack">
                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="published" <?= $recipe['status'] === 'published' ? 'selected' : '' ?>>Terbit</option>
                        <option value="draft" <?= $recipe['status'] === 'draft' ? 'selected' : '' ?>>Draf</option>
                    </select>
                </div>
                <div class="field">
                    <label for="published_at">Tarikh terbit</label>
                    <input type="datetime-local" id="published_at" name="published_at" value="<?= e($publishedValue) ?>">
                </div>
                <label class="checkbox-field" style="padding-top:0">
                    <input type="checkbox" name="is_featured" value="1" <?= !empty($recipe['is_featured']) ? 'checked' : '' ?>>
                    Tanda sebagai pilihan editor
                </label>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= icon('check', 'icon-sm') ?> <?= $isEdit ? 'Simpan perubahan' : 'Simpan resepi' ?></button>
                    <a href="<?= $adminBase ?>/recipes.php" class="btn btn-ghost">Batal</a>
                </div>
                <?php if ($isEdit): ?>
                    <a href="<?= url('resepi/' . $recipe['slug']) ?>" target="_blank" rel="noopener" class="btn-link">Lihat resepi di laman ↗</a>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>Gambar utama</h2><p>JPG, PNG atau WebP.</p></div></div>
            <div class="card-body form-stack">
                <div class="image-preview">
                    <img src="<?= e($imagePreview) ?>" alt="Pratonton gambar" id="imagePreview">
                    <div class="image-meta">
                        <strong><?= $recipe['image'] !== '' ? 'Gambar semasa' : 'Tiada gambar' ?></strong>
                        <span>Disyorkan 1200 × 800 px. Maksimum 15MB.</span>
                    </div>
                </div>
                <div class="upload-row">
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" data-preview="#imagePreview">
                </div>
                <?php if ($recipe['image'] !== ''): ?>
                    <label class="checkbox-field" style="padding-top:0">
                        <input type="checkbox" name="remove_image" value="1"> Buang gambar semasa
                    </label>
                <?php endif; ?>
                <div class="field">
                    <label for="image_credit">Kredit gambar</label>
                    <input type="text" id="image_credit" name="image_credit" value="<?= e($recipe['image_credit']) ?>" maxlength="255" placeholder="Nama jurugambar, lesen, sumber">
                </div>
                <div class="field">
                    <label for="video_url">URL video (pilihan)</label>
                    <input type="url" id="video_url" name="video_url" value="<?= e($recipe['video_url']) ?>" maxlength="255" placeholder="https://youtube.com/…">
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-head"><div><h2>Butiran resepi</h2></div></div>
            <div class="card-body form-stack">
                <div class="form-grid">
                    <div class="field">
                        <label for="prep_minutes">Penyediaan (min)</label>
                        <input type="number" id="prep_minutes" name="prep_minutes" value="<?= (int) $recipe['prep_minutes'] ?>" min="0" max="1440">
                    </div>
                    <div class="field">
                        <label for="cook_minutes">Memasak (min)</label>
                        <input type="number" id="cook_minutes" name="cook_minutes" value="<?= (int) $recipe['cook_minutes'] ?>" min="0" max="1440">
                    </div>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="servings">Hidangan</label>
                        <input type="number" id="servings" name="servings" value="<?= (int) $recipe['servings'] ?>" min="1" max="100">
                    </div>
                    <div class="field">
                        <label for="difficulty">Kesukaran</label>
                        <select id="difficulty" name="difficulty">
                            <?php foreach (['Mudah', 'Sederhana', 'Sukar'] as $d): ?>
                                <option value="<?= $d ?>" <?= $recipe['difficulty'] === $d ? 'selected' : '' ?>><?= $d ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="cuisine">Jenis masakan</label>
                        <input type="text" id="cuisine" name="cuisine" value="<?= e($recipe['cuisine']) ?>" maxlength="60">
                    </div>
                    <div class="field">
                        <label for="calories">Kalori (kcal)</label>
                        <input type="number" id="calories" name="calories" value="<?= e($recipe['calories']) ?>" min="0" max="5000" placeholder="Pilihan">
                    </div>
                </div>
            </div>
        </div>

        <?php if ($isEdit): ?>
            <div class="card">
                <div class="card-head"><div><h2 style="color:var(--danger)">Zon bahaya</h2></div></div>
                <div class="card-body">
                    <p style="font-size:11.5px;color:var(--muted);margin-bottom:10px">Padam resepi ini secara kekal, termasuk ulasan dan penilaian.</p>
                    <button type="submit" form="deleteRecipeForm" class="btn btn-danger btn-block"><?= icon('close', 'icon-sm') ?> Padam resepi</button>
                </div>
            </div>
        <?php endif; ?>
    </div>
</form>

<?php if ($isEdit): ?>
    <form method="post" action="<?= $adminBase ?>/recipes.php" id="deleteRecipeForm" data-confirm="Padam resepi “<?= e($recipe['title']) ?>”? Tindakan ini tidak boleh dibatalkan.">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" value="<?= $id ?>">
        <input type="hidden" name="return" value="admin/recipes.php">
    </form>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
