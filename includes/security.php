<?php
declare(strict_types=1);

/**
 * Lapisan keselamatan ringkas:
 * - sekat bot/scraper yang diketahui
 * - sekat laluan serangan biasa
 * - had kadar (rate limit) per IP
 * - sekat corak serangan dalam query string
 */

if (PHP_SAPI === 'cli') {
    return;
}

if (!defined('APP_ROOT')) {
    define('APP_ROOT', dirname(__DIR__));
}

/* ---------- IP pelanggan (hormati Cloudflare) ---------- */
function sec_client_ip(): string
{
    $ip = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');
    if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
        $xff = (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
        if ($xff !== '') {
            $parts = explode(',', $xff);
            $ip = trim($parts[0]);
        }
    }
    if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }
    return $ip;
}

function sec_block(int $code = 403, string $msg = 'Forbidden'): void
{
    http_response_code($code);
    header('Content-Type: text/plain; charset=utf-8');
    exit($msg);
}

/* ---------- Kaedah HTTP ---------- */
$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
if (!in_array($method, ['GET', 'POST', 'HEAD', 'OPTIONS'], true)) {
    sec_block(405, 'Method Not Allowed');
}

/* ---------- Laluan berbahaya ---------- */
$path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
$dangerousPaths = [
    '.env', '.git', '.svn', 'wp-admin', 'wp-login', 'xmlrpc.php',
    'phpmyadmin', 'phpMyAdmin', 'config.php.bak', 'composer.json',
    'composer.lock', '.sql', '.bak', '.ini', '.log',
];
foreach ($dangerousPaths as $needle) {
    if (stripos($path, $needle) !== false) {
        // Benarkan fail awam yang sah: robots.txt, sitemap.php, sitemap.xml
        if (!in_array(basename($path), ['robots.txt', 'sitemap.php', 'sitemap.xml', 'sw.js'], true)) {
            sec_block(403, 'Forbidden');
        }
    }
}

/* ---------- User-Agent bot jahat ---------- */
$ua = strtolower((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
$badBots = [
    'ahrefsbot', 'semrushbot', 'mj12bot', 'dotbot', 'petalbot', 'bytespider',
    'gptbot', 'ccbot', 'dataforseo', 'screaming frog', 'blexbot', 'yandexbot',
    'baiduspider', 'sogou', 'exabot', 'ia_archiver', 'scrapy',
    // Generic HTTP clients intentionally NOT blocked (may be used by API clients).
];
foreach ($badBots as $bot) {
    if ($ua !== '' && str_contains($ua, $bot)) {
        // Benarkan Google/Bing walaupun mengandungi 'bot' — senarai di atas tidak termasuknya
        sec_block(403, 'Forbidden');
    }
}

/* ---------- Sekat IP yang disenaraihitamkan manual ---------- */
$blockFile = APP_ROOT . '/storage/blocked-ips.txt';
if (is_file($blockFile)) {
    $blocked = array_filter(array_map('trim', file($blockFile, FILE_IGNORE_NEW_LINES) ?: []));
    if (in_array(sec_client_ip(), $blocked, true)) {
        sec_block(403, 'Forbidden');
    }
}

/* ---------- Had kadar per IP ---------- */
$ip = sec_client_ip();
$limit = 300;   // permintaan per minit per IP
$window = 60;   // saat
$dir = APP_ROOT . '/storage/ratelimit';
if (!is_dir($dir)) {
    @mkdir($dir, 0775, true);
}
$file = $dir . '/' . md5($ip) . '.json';
$now = time();
$data = ['start' => $now, 'count' => 0];
if (is_file($file)) {
    $decoded = json_decode((string) file_get_contents($file), true);
    if (is_array($decoded) && isset($decoded['start'], $decoded['count'])
        && ($now - (int) $decoded['start']) < $window) {
        $data = ['start' => (int) $decoded['start'], 'count' => (int) $decoded['count']];
    }
}
$data['count']++;
if ($data['count'] > $limit) {
    http_response_code(429);
    header('Retry-After: ' . $window);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Too Many Requests');
}
file_put_contents($file, json_encode($data), LOCK_EX);

/* ---------- Corak serangan dalam query string ---------- */
$query = (string) ($_SERVER['QUERY_STRING'] ?? '');
$attackPatterns = [
    '/\.\.\//',
    '/union\s+select/i',
    '/select\s+.+\s+from/i',
    '/insert\s+into/i',
    '/drop\s+table/i',
    '/<script/i',
    '/javascript:/i',
    '/base64_decode/i',
    '/eval\s*\(/i',
];
foreach ($attackPatterns as $pat) {
    if ($query !== '' && preg_match($pat, $query)) {
        sec_block(403, 'Forbidden');
    }
}

/* ---------- Pembersihan fail lama (1% peluang) ---------- */
if (mt_rand(1, 100) === 1) {
    foreach (glob($dir . '/*.json') ?: [] as $f) {
        if (is_file($f) && (time() - (int) filemtime($f)) > 300) {
            @unlink($f);
        }
    }
}