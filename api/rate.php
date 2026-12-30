<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(['ok' => false, 'message' => 'Kaedah tidak dibenarkan.'], 405);
}

$isJson = str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json');
$input  = $isJson ? request_json_body() : $_POST;

$token = (string) ($input['csrf_token'] ?? '');
if (!verify_csrf($token)) {
    json_response(['ok' => false, 'message' => 'Token keselamatan tidak sah. Sila muat semula halaman.'], 419);
}

$recipeId = (int) ($input['recipe_id'] ?? 0);
$rating   = (int) ($input['rating'] ?? 0);

if ($recipeId < 1 || $rating < 1 || $rating > 5) {
    json_response(['ok' => false, 'message' => 'Penilaian tidak sah.'], 422);
}

$stmt = db()->prepare("SELECT id FROM recipes WHERE id = ? AND status = 'published' LIMIT 1");
$stmt->execute([$recipeId]);
if (!$stmt->fetchColumn()) {
    json_response(['ok' => false, 'message' => 'Resepi tidak ditemui.'], 404);
}

try {
    $device = device_id();
    $stmt = db()->prepare('INSERT INTO ratings (recipe_id, device_id, rating, created_at) VALUES (?, ?, ?, NOW())
                           ON DUPLICATE KEY UPDATE rating = VALUES(rating), created_at = NOW()');
    $stmt->execute([$recipeId, $device, $rating]);

    db()->prepare('UPDATE recipes SET
                    rating_sum = (SELECT COALESCE(SUM(rating), 0) FROM ratings WHERE recipe_id = ?),
                    rating_count = (SELECT COUNT(*) FROM ratings WHERE recipe_id = ?)
                   WHERE id = ?')->execute([$recipeId, $recipeId, $recipeId]);

    $stmt = db()->prepare('SELECT rating_sum, rating_count FROM recipes WHERE id = ?');
    $stmt->execute([$recipeId]);
    $summary = $stmt->fetch() ?: ['rating_sum' => 0, 'rating_count' => 0];
    $count = (int) $summary['rating_count'];
    $average = $count > 0 ? round((int) $summary['rating_sum'] / $count, 1) : 0;

    json_response([
        'ok'      => true,
        'average' => $average,
        'count'   => $count,
        'message' => 'Terima kasih! Penilaian anda telah disimpan.',
    ]);
} catch (Throwable $e) {
    error_log('Rating failed: ' . $e->getMessage());
    json_response(['ok' => false, 'message' => 'Maaf, penilaian tidak dapat disimpan.'], 500);
}
