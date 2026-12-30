<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    redirect('semua-resepi');
}
require_csrf();

if (setting('comments_enabled', '1') !== '1') {
    flash('error', 'Ulasan ditutup buat sementara waktu.');
    redirect('semua-resepi');
}

if (trim((string) ($_POST['website'] ?? '')) !== '') {
    flash('success', 'Terima kasih! Ulasan anda telah dihantar untuk semakan.');
    redirect('semua-resepi');
}

$recipeId = (int) ($_POST['recipe_id'] ?? 0);
$name     = trim((string) ($_POST['name'] ?? ''));
$email    = trim((string) ($_POST['email'] ?? ''));
$comment  = trim((string) ($_POST['comment'] ?? ''));

$stmt = db()->prepare('SELECT slug, title FROM recipes WHERE id = ? AND status = ? LIMIT 1');
$stmt->execute([$recipeId, 'published']);
$recipe = $stmt->fetch();

if (!$recipe) {
    flash('error', 'Resepi tidak ditemui.');
    redirect('semua-resepi');
}
$back = 'resepi/' . $recipe['slug'] . '#ulasan';

if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 80) {
    flash('error', 'Sila masukkan nama antara 2 hingga 80 aksara.');
    redirect($back);
}
if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    flash('error', 'Alamat e-mel tidak sah.');
    redirect($back);
}
if (mb_strlen($comment) < 5) {
    flash('error', 'Ulasan terlalu pendek. Sila tulis sekurang-kurangnya 5 aksara.');
    redirect($back);
}
if (mb_strlen($comment) > 1200) {
    flash('error', 'Ulasan terlalu panjang. Sila ringkaskan kepada 1,200 aksara.');
    redirect($back);
}

$linkCount = preg_match_all('~https?://~i', $comment);
$status = $linkCount > 2 ? 'spam' : 'pending';

try {
    $stmt = db()->prepare('INSERT INTO comments (recipe_id, name, email, comment, status, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())');
    $stmt->execute([$recipeId, $name, $email, $comment, $status, client_ip()]);
    if ($status === 'spam') {
        flash('error', 'Ulasan anda dikesan mengandungi terlalu banyak pautan dan tidak diterbitkan.');
    } else {
        flash('success', 'Terima kasih! Ulasan anda telah dihantar dan akan disemak sebelum diterbitkan.');
    }
} catch (Throwable $e) {
    error_log('Comment failed: ' . $e->getMessage());
    flash('error', 'Maaf, ulasan tidak dapat dihantar. Sila cuba lagi.');
}

redirect($back);
