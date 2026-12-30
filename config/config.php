<?php
/**
 * Pimaipi Resepi — konfigurasi utama
 * ----------------------------------
 * Ubah DB_* di bawah jika anda pindah ke hosting lain.
 */

declare(strict_types=1);

date_default_timezone_set('Asia/Kuala_Lumpur');
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}

// Konfigurasi tempatan (tidak dijejak oleh Git):
// salin config/config.local.example.php -> config/config.local.php
$localConfig = __DIR__ . '/config.local.php';
if (is_file($localConfig)) {
    require_once $localConfig;
}

// Debug: set kepada true hanya semasa membangun.
if (!defined('APP_DEBUG')) {
    define('APP_DEBUG', filter_var(getenv('PIMAIPI_DEBUG') ?: '0', FILTER_VALIDATE_BOOL));
}
define('APP_ROOT', dirname(__DIR__));
define('APP_VERSION', '1.0.0');

// Lapisan keselamatan (bot, rate limit, serangan).
require_once APP_ROOT . '/includes/security.php';

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', APP_ROOT . '/storage/php-error.log');
}

// --- Pangkalan data ---
// Tetapkan dalam config/config.local.php (disyorkan) atau melalui
// pemboleh ubah persekitaran PIMAIPI_DB_HOST / _NAME / _USER / _PASS.
if (!defined('DB_HOST')) define('DB_HOST', getenv('PIMAIPI_DB_HOST') ?: '127.0.0.1');
if (!defined('DB_NAME')) define('DB_NAME', getenv('PIMAIPI_DB_NAME') ?: 'pimaipi_resepi');
if (!defined('DB_USER')) define('DB_USER', getenv('PIMAIPI_DB_USER') ?: 'pimaipi_user');
if (!defined('DB_PASS')) define('DB_PASS', getenv('PIMAIPI_DB_PASS') ?: '');
if (!defined('DB_CHARSET')) define('DB_CHARSET', 'utf8mb4');

// --- Sesi ---
$forwardedProto = strtolower(trim((string) (explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0] ?? '')));
define('APP_HTTPS', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $forwardedProto === 'https');

if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    session_name('pimaipi_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => APP_HTTPS,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once APP_ROOT . '/config/database.php';
require_once APP_ROOT . '/includes/functions.php';

// Pastikan folder simpanan wujud.
foreach ([APP_ROOT . '/storage', APP_ROOT . '/uploads/recipes'] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

// Sekatan ringkas jika mod penyelenggaraan dihidupkan (kecuali admin).
if (PHP_SAPI !== 'cli') {
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $isAdminArea = str_contains($uri, '/admin');
    if (!empty(setting('maintenance')) && !$isAdminArea && !is_logged_in()) {
        http_response_code(503);
        header('Content-Type: text/html; charset=utf-8');
        $siteName = e(setting('site_name', 'Pimaipi Resepi'));
        echo '<!DOCTYPE html><html lang="ms"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Sebentar lagi — ' . $siteName . '</title><style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#FDF8F0;color:#1C1917;font-family:system-ui,sans-serif;text-align:center;padding:24px}div{max-width:460px}h1{font-size:2rem;margin:0 0 12px}p{color:#6B6259;line-height:1.7}</style></head><body><div><div style="font-size:3rem">🍲</div><h1>Dapur kami sedang berehat</h1><p>Kami sedang mengemas kini resepi. Sila kembali sebentar lagi.</p></div></body></html>';
        exit;
    }
}
