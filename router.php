<?php
declare(strict_types=1);

/**
 * Router untuk pelayan terbina dalam PHP (pembangunan tempatan sahaja):
 *
 *   php -S 127.0.0.1:8000 router.php
 *
 * Router ini menyekat fail/direktori sensitif dan menghantar laluan cantik
 * (contoh: /resepi/nasi-lemak) kepada index.php.
 */

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$path    = rawurldecode($uriPath);

$blockedPrefixes = [
    '/config/',
    '/storage/',
    '/database/',
    '/docs/',
    '/deploy/',
    '/includes/',
    '/ai/',
    '/admin/includes/',
];

foreach ($blockedPrefixes as $prefix) {
    if (str_starts_with($path, $prefix)) {
        http_response_code(404);
        exit('Not Found');
    }
}

if (
    $path === '/install.php'
    || preg_match('~^/\.~', $path)
    || preg_match('~\.(sql|md|log|ini|bak|env|sh|bat|ps1|zip|gz|example)$~i', $path)
) {
    http_response_code(404);
    exit('Not Found');
}

if (str_starts_with($path, '/uploads/') && preg_match('~\.(php|phtml|phar)$~i', $path)) {
    http_response_code(404);
    exit('Not Found');
}

$publicFile = __DIR__ . $path;
if ($path !== '/' && is_file($publicFile)) {
    return false;
}

require __DIR__ . '/index.php';
