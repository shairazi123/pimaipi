<?php
require_once __DIR__ . '/includes/bootstrap.php';

$adminActive = 'categories';
$adminTitle = 'Kategori';
$adminSubtitle = 'Susun kategori supaya pembaca mudah menemui resepi.';

$editId = (int) ($_GET['edit'] ?? 0);
$edit = [
    'id' => 0,
    'name' => '',
    'slug' => '',
    'description' => '',
    'icon' => '🍲',
    'color' => '#C2410C',
    'sort_order' => 0,
];

if ($editId > 0) {
    $stmt = db()->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([$editId]);
    $found = $stmt->fetch();
    if ($found) {
        $edit = $found;
    }
}

if (is_post()) {
    require_csrf();
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $slugInput = trim((string) ($_POST['slug'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $icon = trim((string) ($_POST['icon'] ?? '🍲'));
        $color = trim((string) ($_POST['color'] ?? '#C2410C'));
        $sort = (int) ($_POST['sort_order'] ?? 0);

        if ($name === '') {
            flash('error', 'Nama kategori diperlukan.');
            redirect('admin/categories.php' . ($id ? '?edit=' . $id : ''));
        }
        $slug = $slugInput !== '' ? slugify($slugInput) : slugify($name);
        $stmt = db()->prepare('SELECT COUNT(*) FROM categories WHERE slug = ? AND id <> ?');
        $stmt->execute([$slug, $id]);
        if ((int) $stmt->fetchColumn() > 0) {
            $slug .= '-' . time();
        }
        if (!preg_match('/^#[0-9a-f]{6}$/i', $color)) {
            $color = '#C2410C';
        }
        if ($icon === '') {
            $icon = '🍲';
        }

        if ($id > 0) {
            $stmt = db()->prepare('UPDATE categories SET name=?, slug=?, description=?, icon=?, color=?, sort_order=? WHERE id=?');
            $stmt->execute([$name, $slug, $description, $icon, $color, $sort, $id]);
            flash('success', 'Kategori dikemas kini.');
        } else {
            $stmt = db()->prepare('INSERT INTO categories (name, slug, description, icon, color, sort_order) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$name, $slug, $description, $icon, $color, $sort]);
            flash('success', 'Kategori baharu ditambah.');
        }
        redirect('admin/categories.php');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = db()->prepare('SELECT COUNT(*) FROM recipes WHERE category_id = ?');
        $stmt->execute([$id]);
        $used = (int) $stmt->fetchColumn();
        if ($used > 0) {
            flash('error', 'Kategori ini digunakan oleh ' . $used . ' resepi. Pindahkan resepi tersebut ke kategori lain dahulu.');
        } else {
            db()->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
            flash('success', 'Kategori dipadam.');
        }
        redirect('admin/categories.php');
    }
}

$categories = db()->query("SELECT c.*, COUNT(r.id) AS recipe_count
                           FROM categories c LEFT JOIN recipes r ON r.category_id = c.id
                           GROUP BY c.id ORDER BY c.sort_order ASC, c.name ASC")->fetchAll();
?>
<?php include __DIR__ . '/includes/header.php'; ?>

<div class="grid-2">
    <div class="card">
        <div class="card-head">
            <div><h2>Senarai kategori</h2><p><?= count($categories) ?> kategori tersedia.</p></div>
        </div>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Kategori</th><th>Slug</th><th>Resepi</th><th>Susunan</th><th class="text-right">Tindakan</th></tr></thead>
                <tbody>
                <?php foreach ($categories as $cat): ?>
                    <tr>
                        <td>
                            <div class="table-title">
                                <span style="display:grid;place-items:center;width:38px;height:38px;border-radius:9px;background:<?= e($cat['color']) ?>18;font-size:19px"><?= e($cat['icon']) ?></span>
                                <div>
                                    <strong><?= e($cat['name']) ?></strong>
                                    <small style="max-width:230px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= e(excerpt_text($cat['description'], 60)) ?></small>
                                </div>
                            </div>
                        </td>
                        <td class="row-muted"><?= e($cat['slug']) ?></td>
                        <td><?= (int) $cat['recipe_count'] ?></td>
                        <td><?= (int) $cat['sort_order'] ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-ghost btn-sm" href="<?= $adminBase ?>/categories.php?edit=<?= (int) $cat['id'] ?>">Edit</a>
                                <form method="post" action="<?= $adminBase ?>/categories.php" data-confirm="Padam kategori “<?= e($cat['name']) ?>”?">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $cat['id'] ?>">
                                    <button class="btn btn-danger btn-sm" type="submit" aria-label="Padam"><?= icon('close', 'icon-xs') ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <div class="card-head">
            <div>
                <h2><?= $edit['id'] ? 'Sunting kategori' : 'Kategori baharu' ?></h2>
                <p><?= $edit['id'] ? 'Ubah butiran kategori sedia ada.' : 'Tambah kategori untuk mengelaskan resepi.' ?></p>
            </div>
            <?php if ($edit['id']): ?><a href="<?= $adminBase ?>/categories.php" class="btn-link">Batal</a><?php endif; ?>
        </div>
        <div class="card-body">
            <form method="post" action="<?= $adminBase ?>/categories.php" class="form-stack">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) $edit['id'] ?>">
                <div class="field">
                    <label for="name">Nama kategori *</label>
                    <input type="text" id="name" name="name" required maxlength="80" value="<?= e($edit['name']) ?>" placeholder="Contoh: Lauk">
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="slug">Slug</label>
                        <input type="text" id="slug" name="slug" maxlength="100" value="<?= e($edit['slug']) ?>" placeholder="lauk">
                    </div>
                    <div class="field">
                        <label for="sort_order">Susunan</label>
                        <input type="number" id="sort_order" name="sort_order" value="<?= (int) $edit['sort_order'] ?>" min="0" max="999">
                    </div>
                </div>
                <div class="field">
                    <label for="description">Penerangan</label>
                    <textarea id="description" name="description" rows="3" placeholder="Ringkasan kategori ini…"><?= e($edit['description']) ?></textarea>
                </div>
                <div class="form-grid">
                    <div class="field">
                        <label for="icon">Ikon (emoji)</label>
                        <input type="text" id="icon" name="icon" maxlength="8" value="<?= e($edit['icon']) ?>" placeholder="🍲">
                    </div>
                    <div class="field">
                        <label for="color">Warna</label>
                        <input type="color" id="color" name="color" value="<?= e($edit['color']) ?>">
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= $edit['id'] ? 'Simpan perubahan' : 'Tambah kategori' ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
