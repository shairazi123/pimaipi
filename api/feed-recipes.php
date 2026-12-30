<?php
/**
 * API awam: senarai resepi untuk dipapar dalam Ting Feed.
 * GET /api/feed-recipes.php?limit=3
 */
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 3;
if ($limit < 1) { $limit = 1; }
if ($limit > 10) { $limit = 10; }

try {
    $stmt = db()->prepare(
        "SELECT r.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color, c.icon AS category_icon
         FROM recipes r
         LEFT JOIN categories c ON c.id = r.category_id
         WHERE r.status = 'published'
         ORDER BY RAND()
         LIMIT ?"
    );
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'DB error']);
    exit;
}

$data = [];
foreach ($rows as $r) {
    $desc = $r['excerpt'] ?? '';
    if ($desc === '') {
        $desc = excerpt_text((string) ($r['description'] ?? ''), 120);
    } else {
        $desc = excerpt_text((string) $desc, 120);
    }
    $data[] = [
        'title'    => $r['title'],
        'excerpt'  => $desc,
        'image'    => recipe_img($r),
        'url'      => url('resepi/' . $r['slug']),
        'category' => $r['category_name'] ?? 'Resepi',
    ];
}

echo json_encode(['success' => true, 'recipes' => $data], JSON_UNESCAPED_UNICODE);
exit;