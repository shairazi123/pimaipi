<?php
/**
 * API terima resepi daripada ejen AI / automasi.
 *
 * POST /api/ai-post.php
 * Header: X-API-Key: <ai_post_key>   (atau Authorization: Bearer <key>)
 * Content-Type: application/json
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

header('Allow: GET, POST, OPTIONS');
header('X-Content-Type-Options: nosniff');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$provided = trim((string) ($_SERVER['HTTP_X_API_KEY'] ?? ''));
if ($provided === '') {
    $auth = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if (preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) {
        $provided = trim($m[1]);
    }
}

if (!ai_key_valid($provided)) {
    json_response([
        'ok'      => false,
        'message' => 'Kunci API tidak sah. Sertakan header X-API-Key.',
    ], 401);
}

if ($method === 'GET') {
    json_response([
        'ok'      => true,
        'name'    => 'Pimaipi Resepi — AI Post API',
        'version' => '1.0',
        'endpoint'=> url('api/ai-post.php'),
        'method'  => 'POST',
        'headers' => ['X-API-Key' => '<ai_post_key>', 'Content-Type' => 'application/json'],
        'fields'  => [
            'title'         => 'Wajib. Tajuk resepi.',
            'category'      => 'Nama atau slug kategori. Contoh: Lauk / nasi.',
            'excerpt'       => 'Ringkasan 1–2 ayat.',
            'description'   => 'Penerangan penuh (boleh guna baris baru).',
            'ingredients'   => 'Wajib. Array string atau teks baris baru.',
            'steps'         => 'Wajib. Array string / {title,text} atau teks baris baru.',
            'prep_minutes'  => 'Integer.',
            'cook_minutes'  => 'Integer.',
            'servings'      => 'Integer.',
            'difficulty'    => 'Mudah | Sederhana | Sukar',
            'tips'          => 'Teks tip (baris baru untuk senarai).',
            'tags'          => 'Array atau teks dipisah koma.',
            'calories'      => 'Integer (pilihan).',
            'image_url'     => 'URL gambar (pilihan). Akan dimuat turun.',
            'image_credit'  => 'Kredit gambar (pilihan).',
            'status'        => 'published (lalai) atau draft.',
            'featured'      => 'true/false.',
            'slug'          => 'Pilihan. Jika kosong, dijana dari tajuk.',
        ],
        'example' => [
            'title'        => 'Sambal Tumis Ikan Bilis',
            'category'     => 'Lauk',
            'excerpt'      => 'Sambal tumis pedas manis yang mudah dan cepat.',
            'ingredients'  => ['100 g ikan bilis', '10 tangkai cili kering', '5 ulas bawang merah'],
            'steps'        => ['Rendam cili kering 10 minit.', 'Kisar cili dan bawang.', 'Tumis hingga pecah minyak.'],
            'prep_minutes' => 10,
            'cook_minutes' => 15,
            'servings'     => 4,
            'difficulty'   => 'Mudah',
            'tags'         => ['sambal', 'ikan bilis'],
        ],
    ]);
}

if ($method !== 'POST') {
    json_response(['ok' => false, 'message' => 'Kaedah tidak dibenarkan. Guna POST.'], 405);
}

try {
    $recent = (int) db()->query("SELECT COUNT(*) FROM ai_logs WHERE type = 'api' AND created_at > (NOW() - INTERVAL 1 HOUR)")->fetchColumn();
    if ($recent >= 40) {
        json_response(['ok' => false, 'message' => 'Had kadar exceeded. Cuba lagi dalam sejam.'], 429);
    }
} catch (Throwable $e) {
    // abaikan semakan kadar jika jadual belum sedia
}

$data = request_json_body();
if ($data === []) {
    $data = $_POST;
}
if ($data === []) {
    json_response(['ok' => false, 'message' => 'Badan permintaan kosong. Hantar JSON.'], 422);
}

$title = trim((string) ($data['title'] ?? ''));
if ($title === '') {
    json_response(['ok' => false, 'message' => 'Medan title diperlukan.'], 422);
}

$ingredients = $data['ingredients'] ?? [];
if (is_string($ingredients)) {
    $ingredients = preg_split('/\r\n|\r|\n/', $ingredients) ?: [];
}
$steps = $data['steps'] ?? [];
if (is_string($steps)) {
    $steps = preg_split('/\r\n|\r|\n/', $steps) ?: [];
}
if (!is_array($ingredients) || count(array_filter($ingredients, fn ($v) => is_string($v) ? trim($v) !== '' : is_array($v))) === 0) {
    json_response(['ok' => false, 'message' => 'Medan ingredients diperlukan (array atau teks baris baru).'], 422);
}
if (!is_array($steps) || count($steps) === 0) {
    json_response(['ok' => false, 'message' => 'Medan steps diperlukan (array atau teks baris baru).'], 422);
}

$categoryName = trim((string) ($data['category'] ?? $data['category_name'] ?? 'Lain-lain'));
$categoryId = ensure_category($categoryName);

$imageName = '';
$imageCredit = trim((string) ($data['image_credit'] ?? ''));
if (!empty($data['image_url']) && is_string($data['image_url'])) {
    $downloaded = download_image($data['image_url']);
    if ($downloaded !== null) {
        $imageName = $downloaded;
    }
}

$status = (($data['status'] ?? 'published') === 'draft') ? 'draft' : 'published';
$excerpt = trim((string) ($data['excerpt'] ?? ''));
if ($excerpt === '') {
    $excerpt = excerpt_text((string) ($data['description'] ?? ''), 180);
}

try {
    $id = save_recipe([
        'title'            => $title,
        'slug'             => (string) ($data['slug'] ?? ''),
        'category_id'      => $categoryId,
        'excerpt'          => $excerpt,
        'description'      => (string) ($data['description'] ?? ''),
        'image'            => $imageName,
        'image_credit'     => $imageCredit,
        'video_url'        => (string) ($data['video_url'] ?? ''),
        'prep_minutes'     => $data['prep_minutes'] ?? 0,
        'cook_minutes'     => $data['cook_minutes'] ?? 0,
        'servings'         => $data['servings'] ?? 2,
        'difficulty'       => (string) ($data['difficulty'] ?? 'Mudah'),
        'cuisine'          => (string) ($data['cuisine'] ?? 'Melayu'),
        'ingredients'      => $ingredients,
        'steps'            => $steps,
        'tips'             => (string) ($data['tips'] ?? ''),
        'tags'             => $data['tags'] ?? [],
        'calories'         => $data['calories'] ?? null,
        'is_featured'      => !empty($data['featured']) || !empty($data['is_featured']),
        'status'           => $status,
        'ai_model'         => (string) ($data['model'] ?? 'external-agent'),
        'meta_title'       => (string) ($data['meta_title'] ?? ''),
        'meta_description' => (string) ($data['meta_description'] ?? ''),
    ], 'ai');

    $stmt = db()->prepare('SELECT slug FROM recipes WHERE id = ?');
    $stmt->execute([$id]);
    $slug = (string) $stmt->fetchColumn();

    log_ai('api', 'success', 'Resepi dicipta melalui API: ' . $title, $id, (string) ($data['model'] ?? 'external-agent'));

    json_response([
        'ok'      => true,
        'message' => 'Resepi berjaya dicipta.',
        'recipe'  => [
            'id'        => $id,
            'title'     => $title,
            'slug'      => $slug,
            'status'    => $status,
            'url'       => url('resepi/' . $slug),
            'admin_url' => url('admin/recipe-form.php?id=' . $id),
        ],
    ], 201);
} catch (InvalidArgumentException $e) {
    log_ai('api', 'error', $e->getMessage(), null, (string) ($data['model'] ?? 'external-agent'));
    json_response(['ok' => false, 'message' => $e->getMessage()], 422);
} catch (Throwable $e) {
    error_log('AI post failed: ' . $e->getMessage());
    log_ai('api', 'error', $e->getMessage(), null, (string) ($data['model'] ?? 'external-agent'));
    json_response(['ok' => false, 'message' => 'Ralat pelayan semasa menyimpan resepi.'], 500);
}
