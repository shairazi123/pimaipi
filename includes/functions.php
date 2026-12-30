<?php
declare(strict_types=1);

/* =========================================================
   Pimaipi Resepi — fungsi teras
   ========================================================= */

/* Polyfill ringkas jika sambungan mbstring tidak dipasang. */
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $string, ?string $encoding = null): int
    {
        return preg_match_all('/./us', $string, $m) ? count($m[0]) : 0;
    }
}
if (!function_exists('mb_substr')) {
    function mb_substr(string $string, int $start, ?int $length = null, ?string $encoding = null): string
    {
        $chars = preg_split('//u', $string, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return implode('', array_slice($chars, $start, $length));
    }
}
if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $string, ?string $encoding = null): string
    {
        return strtolower($string);
    }
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Tetapan disimpan dalam jadual `settings` dan di-cache.
 */
function settings_all(): array
{
    if (isset($GLOBALS['__settings_cache']) && is_array($GLOBALS['__settings_cache'])) {
        return $GLOBALS['__settings_cache'];
    }
    $cache = [];
    try {
        foreach (db()->query('SELECT setting_key, setting_value FROM settings') as $row) {
            $cache[$row['setting_key']] = (string) $row['setting_value'];
        }
    } catch (Throwable $e) {
        $cache = [];
    }
    $GLOBALS['__settings_cache'] = $cache;
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $all = settings_all();
    return array_key_exists($key, $all) ? $all[$key] : $default;
}

function set_setting(string $key, string $value): void
{
    $stmt = db()->prepare(
        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([$key, $value]);
    settings_all();
    $GLOBALS['__settings_cache'][$key] = $value;
}

function base_url(string $path = ''): string
{
    static $base = null;

    if ($base === null) {
        if (PHP_SAPI === 'cli') {
            $base = rtrim(setting('site_url', 'http://localhost'), '/');
        } else {
            $scheme = APP_HTTPS ? 'https' : 'http';
            $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
            $appRoot = realpath(APP_ROOT);
            $sub = '';
            if ($docRoot && $appRoot && stripos($appRoot, $docRoot) === 0) {
                $sub = str_replace('\\', '/', substr($appRoot, strlen($docRoot)));
            }
            $base = $scheme . '://' . $host . rtrim($sub, '/');
        }
    }

    return $base . ($path !== '' ? '/' . ltrim($path, '/') : '');
}

function url(string $path = ''): string
{
    return base_url($path);
}

function asset(string $path): string
{
    $file = APP_ROOT . '/' . ltrim($path, '/');
    $ver  = is_file($file) ? filemtime($file) : APP_VERSION;
    return base_url($path) . '?v=' . $ver;
}

function redirect(string $path, int $code = 302): never
{
    $target = preg_match('~^https?://~i', $path) ? $path : url($path);
    header('Location: ' . $target, true, $code);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function slugify(string $text): string
{
    $text = mb_strtolower(trim($text), 'UTF-8');
    $text = str_replace(['&', '@'], ['dan', 'at'], $text);
    $text = preg_replace('/[^\p{L}\p{N}]+/u', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'resepi';
}

function unique_recipe_slug(string $title, int $ignoreId = 0): string
{
    $base = substr(slugify($title), 0, 190);
    $slug = $base;
    $i = 2;
    $stmt = db()->prepare('SELECT COUNT(*) FROM recipes WHERE slug = ? AND id <> ?');
    while (true) {
        $stmt->execute([$slug, $ignoreId]);
        if ((int) $stmt->fetchColumn() === 0) {
            return $slug;
        }
        $slug = $base . '-' . $i;
        $i++;
    }
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token = null): bool
{
    $token ??= $_POST['csrf_token'] ?? '';
    return is_string($token) && $token !== '' && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function require_csrf(): void
{
    if (!verify_csrf()) {
        http_response_code(419);
        exit('Sesi tamat atau token keselamatan tidak sah. Sila muat semula halaman.');
    }
}

/* ---------------- Flash ---------------- */

function flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $items = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $items;
}

/* ---------------- Admin ---------------- */

function is_logged_in(): bool
{
    return !empty($_SESSION['admin_id']);
}

function current_admin(): ?array
{
    static $admin = null;
    if ($admin !== null) {
        return $admin;
    }
    if (!is_logged_in()) {
        return null;
    }
    $stmt = db()->prepare('SELECT * FROM admins WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['admin_id']]);
    $admin = $stmt->fetch() ?: null;
    return $admin;
}

function require_admin(): void
{
    if (!is_logged_in() || current_admin() === null) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '/admin/';
        flash('error', 'Sila log masuk untuk meneruskan.');
        redirect('admin/login.php');
    }
}

function login_throttle_file(string $ip): string
{
    return APP_ROOT . '/storage/login-throttle-' . hash('sha256', $ip) . '.json';
}

/**
 * Baca keadaan percubaan log masuk untuk satu IP.
 *
 * @return array{fails:int,first:int,last:int,lock_until:int}
 */
function login_throttle_read(string $ip): array
{
    $empty = ['fails' => 0, 'first' => 0, 'last' => 0, 'lock_until' => 0];
    $file  = login_throttle_file($ip);
    if (!is_file($file)) {
        return $empty;
    }
    $raw  = @file_get_contents($file);
    $data = $raw !== false ? json_decode($raw, true) : null;
    if (!is_array($data)) {
        return $empty;
    }
    return [
        'fails'      => max(0, (int) ($data['fails'] ?? 0)),
        'first'      => max(0, (int) ($data['first'] ?? 0)),
        'last'       => max(0, (int) ($data['last'] ?? 0)),
        'lock_until' => max(0, (int) ($data['lock_until'] ?? 0)),
    ];
}

/** Baki saat sekatan untuk IP ini (0 jika tiada sekatan aktif). */
function login_throttle_remaining(string $ip): int
{
    $state = login_throttle_read($ip);
    $left  = $state['lock_until'] - time();
    return $left > 0 ? $left : 0;
}

/** Rekod satu percubaan log masuk gagal dan kunci IP jika melebihi had. */
function login_throttle_fail(string $ip): void
{
    $now   = time();
    $state = login_throttle_read($ip);

    // Tetingkap 15 minit; mula semula kiraan jika tetingkap sudah tamat.
    if ($state['first'] === 0 || $now - $state['first'] > 900) {
        $state = ['fails' => 0, 'first' => $now, 'last' => $now, 'lock_until' => 0];
    }

    $state['fails']++;
    $state['last'] = $now;

    if ($state['fails'] >= 10) {
        $state['lock_until'] = $now + 3600;       // 10+ gagal: kunci 1 jam
    } elseif ($state['fails'] >= 6) {
        $state['lock_until'] = $now + 900;        // 6+ gagal: kunci 15 minit
    }

    $file = login_throttle_file($ip);
    $dir  = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $fh = @fopen($file, 'c');
    if ($fh !== false) {
        if (flock($fh, LOCK_EX)) {
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, (string) json_encode($state));
            fflush($fh);
            flock($fh, LOCK_UN);
        }
        fclose($fh);
    }
}

/** Padam rekod kegagalan selepas log masuk berjaya. */
function login_throttle_reset(string $ip): void
{
    $file = login_throttle_file($ip);
    if (is_file($file)) {
        @unlink($file);
    }
}

/** Buang fail throttle lama supaya folder tidak membengkak. */
function login_throttle_gc(): void
{
    if (random_int(1, 50) !== 1) {
        return;
    }
    $files = glob(APP_ROOT . '/storage/login-throttle-*.json') ?: [];
    $cutoff = time() - 86400;
    foreach ($files as $file) {
        if (@filemtime($file) < $cutoff) {
            @unlink($file);
        }
    }
}

function login_admin(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $admin['id'];
    $_SESSION['admin_name'] = $admin['name'] ?: $admin['username'];
    db()->prepare('UPDATE admins SET last_login = NOW() WHERE id = ?')->execute([(int) $admin['id']]);
}

function logout_admin(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/* ---------------- Tarikh ---------------- */

function format_date(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return '—';
    }
    $bulan = ['Januari', 'Februari', 'Mac', 'April', 'Mei', 'Jun', 'Julai', 'Ogos', 'September', 'Oktober', 'November', 'Disember'];
    $out = date('j', $ts) . ' ' . $bulan[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
    if ($withTime) {
        $out .= ', ' . date('g:i A', $ts);
    }
    return $out;
}

function time_ago(?string $date): string
{
    if (!$date) {
        return '';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return '';
    }
    $diff = time() - $ts;
    if ($diff < 60) return 'baru sahaja';
    if ($diff < 3600) return floor($diff / 60) . ' minit lalu';
    if ($diff < 86400) return floor($diff / 3600) . ' jam lalu';
    if ($diff < 604800) return floor($diff / 86400) . ' hari lalu';
    if ($diff < 2592000) return floor($diff / 604800) . ' minggu lalu';
    return format_date($date);
}

/* ---------------- Resepi ---------------- */

function img_url(?string $file): string
{
    $file = trim((string) $file);
    if ($file === '') {
        return asset('assets/img/placeholder.svg');
    }
    if (preg_match('~^https?://~i', $file)) {
        return $file;
    }
    if (is_file(APP_ROOT . '/uploads/recipes/' . $file)) {
        return url('uploads/recipes/' . rawurlencode($file));
    }
    return asset('assets/img/placeholder.svg');
}

function recipe_img(array $recipe): string
{
    return img_url($recipe['image'] ?? null);
}

function excerpt_text(string $text, int $limit = 150): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $limit)) . '…';
}

function recipe_ingredients(array $recipe): array
{
    $raw = $recipe['ingredients'] ?? '[]';
    $data = is_array($raw) ? $raw : json_decode((string) $raw, true);
    return is_array($data) ? array_values(array_filter(array_map('trim', $data), fn ($v) => $v !== '')) : [];
}

function recipe_steps(array $recipe): array
{
    $raw = $recipe['steps'] ?? '[]';
    $data = is_array($raw) ? $raw : json_decode((string) $raw, true);
    if (!is_array($data)) {
        return [];
    }
    $out = [];
    foreach ($data as $step) {
        if (is_array($step)) {
            $out[] = [
                'title' => trim((string) ($step['title'] ?? '')),
                'text'  => trim((string) ($step['text'] ?? '')),
            ];
        } else {
            $out[] = ['title' => '', 'text' => trim((string) $step)];
        }
    }
    return array_values(array_filter($out, fn ($s) => $s['text'] !== ''));
}

function recipe_total_minutes(array $recipe): int
{
    return max(0, (int) ($recipe['prep_minutes'] ?? 0)) + max(0, (int) ($recipe['cook_minutes'] ?? 0));
}

function format_minutes(int $minutes): string
{
    if ($minutes <= 0) {
        return '—';
    }
    if ($minutes < 60) {
        return $minutes . ' min';
    }
    $h = intdiv($minutes, 60);
    $m = $minutes % 60;
    return $h . ' jam' . ($m > 0 ? ' ' . $m . ' min' : '');
}

function rating_avg(array $recipe): float
{
    $count = (int) ($recipe['rating_count'] ?? 0);
    if ($count < 1) {
        return 0.0;
    }
    return round((int) ($recipe['rating_sum'] ?? 0) / $count, 1);
}

function stars_html(float $avg, int $count = -1): string
{
    $html = '<span class="stars" aria-label="Penilaian ' . e((string) $avg) . ' daripada 5">';
    for ($i = 1; $i <= 5; $i++) {
        $class = $avg >= $i - 0.25 ? 'star full' : ($avg >= $i - 0.75 ? 'star half' : 'star empty');
        $html .= '<span class="' . $class . '" aria-hidden="true">★</span>';
    }
    if ($count >= 0) {
        $html .= '<span class="star-count">' . ($count > 0 ? e((string) $count) . ' ulasan' : 'Belum dinilai') . '</span>';
    }
    return $html . '</span>';
}

function get_categories(bool $withCount = true): array
{
    static $cache = [];
    $key = $withCount ? 'count' : 'plain';
    if (isset($cache[$key])) {
        return $cache[$key];
    }
    if ($withCount) {
        $sql = "SELECT c.*, COUNT(r.id) AS recipe_count
                FROM categories c
                LEFT JOIN recipes r ON r.category_id = c.id AND r.status = 'published'
                GROUP BY c.id
                ORDER BY c.sort_order ASC, c.name ASC";
    } else {
        $sql = 'SELECT * FROM categories ORDER BY sort_order ASC, name ASC';
    }
    $cache[$key] = db()->query($sql)->fetchAll();
    return $cache[$key];
}

function get_category_by_slug(string $slug): ?array
{
    $stmt = db()->prepare('SELECT * FROM categories WHERE slug = ? LIMIT 1');
    $stmt->execute([$slug]);
    return $stmt->fetch() ?: null;
}

function get_recipe_by_slug(string $slug): ?array
{
    $stmt = db()->prepare("SELECT r.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color, c.icon AS category_icon
                           FROM recipes r LEFT JOIN categories c ON c.id = r.category_id
                           WHERE r.slug = ? AND r.status = 'published' LIMIT 1");
    $stmt->execute([$slug]);
    return $stmt->fetch() ?: null;
}

/**
 * Pilih satu slug resepi yang telah diterbitkan secara rawak.
 * Mengembalikan null jika belum ada resepi diterbitkan.
 */
function random_recipe_slug(): ?string
{
    $slug = db()->query("SELECT slug FROM recipes WHERE status = 'published' ORDER BY RAND() LIMIT 1")->fetchColumn();
    return is_string($slug) && $slug !== '' ? $slug : null;
}

function category_color(array $category): string
{
    $color = trim((string) ($category['color'] ?? ''));
    return preg_match('/^#[0-9a-f]{3,8}$/i', $color) ? $color : '#C2410C';
}

function category_name(?int $id): string
{
    foreach (get_categories(false) as $c) {
        if ((int) $c['id'] === $id) {
            return $c['name'];
        }
    }
    return 'Lain-lain';
}

/* ---------------- Pagination ---------------- */

function pagination(int $total, int $perPage, int $current, string $baseUrl): string
{
    $pages = (int) ceil($total / max(1, $perPage));
    if ($pages <= 1) {
        return '';
    }
    $current = max(1, min($pages, $current));
    $sep = str_contains($baseUrl, '?') ? '&' : '?';
    $link = fn (int $p): string => e($baseUrl . $sep . 'page=' . $p);
    $out = '<nav class="pagination" aria-label="Navigasi halaman">';
    if ($current > 1) {
        $out .= '<a class="page-btn" href="' . $link($current - 1) . '" aria-label="Halaman sebelumnya">‹</a>';
    }
    $start = max(1, $current - 2);
    $end   = min($pages, $current + 2);
    if ($start > 1) {
        $out .= '<a class="page-btn" href="' . $link(1) . '">1</a>';
        if ($start > 2) $out .= '<span class="page-dots">…</span>';
    }
    for ($p = $start; $p <= $end; $p++) {
        $out .= $p === $current
            ? '<span class="page-btn is-active" aria-current="page">' . $p . '</span>'
            : '<a class="page-btn" href="' . $link($p) . '">' . $p . '</a>';
    }
    if ($end < $pages) {
        if ($end < $pages - 1) $out .= '<span class="page-dots">…</span>';
        $out .= '<a class="page-btn" href="' . $link($pages) . '">' . $pages . '</a>';
    }
    if ($current < $pages) {
        $out .= '<a class="page-btn" href="' . $link($current + 1) . '" aria-label="Halaman seterusnya">›</a>';
    }
    return $out . '</nav>';
}

/* ---------------- Peranti & IP ---------------- */

function client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/**
 * Negara pelawat daripada header Cloudflare (CF-IPCountry).
 * Mengembalikan kod ISO dua huruf, atau string kosong jika tidak diketahui.
 */
function visitor_country(): string
{
    $country = strtoupper(trim((string) ($_SERVER['HTTP_CF_IPCOUNTRY'] ?? '')));
    return preg_match('/^[A-Z]{2}$/', $country) ? $country : '';
}

function is_malaysian_visitor(): bool
{
    return visitor_country() === 'MY';
}

function is_bot_ua(string $ua): bool
{
    return (bool) preg_match('/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|preview|curl|wget|python/i', $ua);
}

/**
 * Ringkasan ringkas pelayar/pengguna bagi laporan pengunjung.
 *
 * @return array{device:string,browser:string,os:string}
 */
function parse_user_agent_simple(string $ua): array
{
    $device = 'Desktop';
    $lower = strtolower($ua);
    if (preg_match('/ipad|tablet/i', $ua)) {
        $device = 'Tablet';
    } elseif (preg_match('/mobile|android|iphone|ipod|blackberry|windows phone/i', $ua)) {
        $device = 'Mobile';
    }
    if (is_bot_ua($ua)) {
        $device = 'Bot';
    }

    $browser = 'Lain-lain';
    if (str_contains($ua, 'Edg/')) {
        $browser = 'Edge';
    } elseif (str_contains($ua, 'OPR/') || str_contains($ua, 'Opera')) {
        $browser = 'Opera';
    } elseif (str_contains($ua, 'Chrome/')) {
        $browser = 'Chrome';
    } elseif (str_contains($ua, 'Firefox/')) {
        $browser = 'Firefox';
    } elseif (str_contains($ua, 'Safari/') && !str_contains($ua, 'Chrome/')) {
        $browser = 'Safari';
    }

    $os = 'Lain-lain';
    if (str_contains($ua, 'Windows')) {
        $os = 'Windows';
    } elseif (str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh')) {
        $os = 'macOS';
    } elseif (str_contains($ua, 'Android')) {
        $os = 'Android';
    } elseif (str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') || str_contains($ua, 'iOS')) {
        $os = 'iOS';
    } elseif (str_contains($ua, 'Linux')) {
        $os = 'Linux';
    }

    return ['device' => $device, 'browser' => $browser, 'os' => $os];
}

/**
 * Rekod satu paparan halaman awam untuk laporan pengunjung.
 */
function track_visit(string $path = '', string $pageTitle = ''): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    if ($uri === '' || str_contains($uri, '/admin')) {
        return;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        return;
    }

    try {
        $visitorId = device_id();
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $country = visitor_country();
        $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500);
        $parsed = parse_user_agent_simple($ua);
        $referrer = substr((string) ($_SERVER['HTTP_REFERER'] ?? ''), 0, 500);
        $query = substr((string) (parse_url($uri, PHP_URL_QUERY) ?? ''), 0, 255);
        $cleanPath = trim($path, '/');
        if ($cleanPath === '') {
            $cleanPath = 'beranda';
        }
        $cleanPath = substr($cleanPath, 0, 255);
        $title = substr($pageTitle, 0, 200);

        $stmt = db()->prepare(
            'INSERT INTO visitors (visitor_id, ip, country, path, page_title, query, referrer, user_agent, device_type, browser, os, is_bot)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $visitorId,
            $ip,
            $country,
            $cleanPath,
            $title,
            $query,
            $referrer,
            $ua,
            $parsed['device'],
            $parsed['browser'],
            $parsed['os'],
            is_bot_ua($ua) ? 1 : 0,
        ]);
    } catch (Throwable $e) {
        error_log('track_visit failed: ' . $e->getMessage());
    }
}

function device_id(): string
{
    if (!empty($_COOKIE['pimaipi_device']) && preg_match('/^[a-f0-9]{32}$/', $_COOKIE['pimaipi_device'])) {
        return $_COOKIE['pimaipi_device'];
    }
    $id = bin2hex(random_bytes(16));
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        setcookie('pimaipi_device', $id, [
            'expires'  => time() + 86400 * 365,
            'path'     => '/',
            'secure'   => APP_HTTPS,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    return $id;
}

/* ---------------- API helpers ---------------- */

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

function request_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function ai_key_valid(string $provided): bool
{
    $stored = setting('ai_post_key');
    return $stored !== '' && $provided !== '' && hash_equals($stored, $provided);
}

function log_ai(string $type, string $status, string $message, ?int $recipeId = null, ?string $model = null): void
{
    try {
        $stmt = db()->prepare('INSERT INTO ai_logs (type, status, message, recipe_id, model, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
        $stmt->execute([$type, $status, mb_substr($message, 0, 2000), $recipeId, $model]);
    } catch (Throwable $e) {
        error_log('AI log failed: ' . $e->getMessage());
    }
}

function ensure_category(string $name): ?int
{
    $name = trim($name);
    if ($name === '') {
        return null;
    }
    $slug = slugify($name);
    $stmt = db()->prepare('SELECT id FROM categories WHERE slug = ? OR LOWER(name) = LOWER(?) LIMIT 1');
    $stmt->execute([$slug, $name]);
    $id = $stmt->fetchColumn();
    if ($id) {
        return (int) $id;
    }
    $stmt = db()->prepare("INSERT INTO categories (name, slug, description, icon, color, sort_order) VALUES (?, ?, '', '🍽️', '#C2410C', 99)");
    $stmt->execute([$name, $slug]);
    return (int) db()->lastInsertId();
}

/* ---------------- Simpan resepi ---------------- */

function save_recipe(array $d, string $source = 'manual', ?int $id = null): int
{
    $title = trim((string) ($d['title'] ?? ''));
    if ($title === '') {
        throw new InvalidArgumentException('Tajuk resepi diperlukan.');
    }

    $ingredients = $d['ingredients'] ?? [];
    if (is_string($ingredients)) {
        $ingredients = preg_split('/\r\n|\r|\n/', $ingredients) ?: [];
    }
    $ingredients = array_values(array_filter(array_map(fn ($v) => trim((string) $v), (array) $ingredients), fn ($v) => $v !== ''));

    $steps = $d['steps'] ?? [];
    if (is_string($steps)) {
        $steps = preg_split('/\r\n|\r|\n/', $steps) ?: [];
    }
    $cleanSteps = [];
    foreach ((array) $steps as $step) {
        if (is_array($step)) {
            $text = trim((string) ($step['text'] ?? ''));
            if ($text !== '') {
                $cleanSteps[] = ['title' => trim((string) ($step['title'] ?? '')), 'text' => $text];
            }
        } else {
            $text = trim((string) $step);
            if ($text !== '') {
                $cleanSteps[] = ['title' => '', 'text' => $text];
            }
        }
    }

    if ($ingredients === []) {
        throw new InvalidArgumentException('Sekurang-kurangnya satu bahan diperlukan.');
    }
    if ($cleanSteps === []) {
        throw new InvalidArgumentException('Sekurang-kurangnya satu langkah memasak diperlukan.');
    }

    $tags = $d['tags'] ?? [];
    if (is_array($tags)) {
        $tags = implode(', ', array_filter(array_map('trim', $tags)));
    }
    $tags = trim((string) $tags);

    $status     = in_array(($d['status'] ?? 'published'), ['published', 'draft'], true) ? $d['status'] : 'published';
    $difficulty = in_array(($d['difficulty'] ?? 'Mudah'), ['Mudah', 'Sederhana', 'Sukar'], true) ? $d['difficulty'] : 'Mudah';
    $categoryId = isset($d['category_id']) && $d['category_id'] !== '' ? (int) $d['category_id'] : null;
    if ($categoryId !== null) {
        $chk = db()->prepare('SELECT COUNT(*) FROM categories WHERE id = ?');
        $chk->execute([$categoryId]);
        if ((int) $chk->fetchColumn() === 0) {
            $categoryId = null;
        }
    }

    $publishedAt = trim((string) ($d['published_at'] ?? ''));
    if ($publishedAt === '') {
        $publishedAt = $status === 'published' ? date('Y-m-d H:i:s') : null;
    }

    $payload = [
        'title'            => $title,
        'slug'             => '',
        'category_id'      => $categoryId,
        'excerpt'          => trim((string) ($d['excerpt'] ?? '')),
        'description'      => trim((string) ($d['description'] ?? '')),
        'image'            => trim((string) ($d['image'] ?? '')),
        'image_credit'     => trim((string) ($d['image_credit'] ?? '')),
        'video_url'        => trim((string) ($d['video_url'] ?? '')),
        'prep_minutes'     => max(0, (int) ($d['prep_minutes'] ?? 0)),
        'cook_minutes'     => max(0, (int) ($d['cook_minutes'] ?? 0)),
        'servings'         => max(1, (int) ($d['servings'] ?? 2)),
        'difficulty'       => $difficulty,
        'cuisine'          => trim((string) ($d['cuisine'] ?? 'Melayu')) ?: 'Melayu',
        'ingredients'      => json_encode($ingredients, JSON_UNESCAPED_UNICODE),
        'steps'            => json_encode($cleanSteps, JSON_UNESCAPED_UNICODE),
        'tips'             => trim((string) ($d['tips'] ?? '')),
        'tags'             => $tags,
        'calories'         => isset($d['calories']) && $d['calories'] !== '' ? max(0, (int) $d['calories']) : null,
        'is_featured'      => !empty($d['is_featured']) ? 1 : 0,
        'status'           => $status,
        'source'           => in_array($source, ['manual', 'ai'], true) ? $source : 'manual',
        'ai_model'         => trim((string) ($d['ai_model'] ?? '')) ?: null,
        'meta_title'       => trim((string) ($d['meta_title'] ?? '')),
        'meta_description' => trim((string) ($d['meta_description'] ?? '')),
        'published_at'     => $publishedAt,
    ];

    $requestedSlug = trim((string) ($d['slug'] ?? ''));
    if ($id !== null) {
        $stmt = db()->prepare('SELECT slug FROM recipes WHERE id = ?');
        $stmt->execute([$id]);
        $currentSlug = (string) ($stmt->fetchColumn() ?: '');
        if ($requestedSlug !== '') {
            // Slug yang diminta mesti unik — tambah akhiran jika bertembung.
            $payload['slug'] = unique_recipe_slug($requestedSlug, $id);
        } elseif ($currentSlug !== '') {
            $payload['slug'] = $currentSlug;
        } else {
            $payload['slug'] = unique_recipe_slug($title, $id);
        }
    } else {
        $payload['slug'] = unique_recipe_slug($requestedSlug !== '' ? $requestedSlug : $title);
    }

    if ($id !== null) {
        $sets = implode(', ', array_map(fn ($k) => "$k = :$k", array_keys($payload)));
        $sql  = "UPDATE recipes SET $sets WHERE id = :id";
        $stmt = db()->prepare($sql);
        $payload['id'] = $id;
        $stmt->execute($payload);
        return $id;
    }

    $cols = implode(', ', array_keys($payload));
    $bind = ':' . implode(', :', array_keys($payload));
    $sql  = "INSERT INTO recipes ($cols) VALUES ($bind)";
    db()->prepare($sql)->execute($payload);
    return (int) db()->lastInsertId();
}

/* ---------------- Gambar ---------------- */

function store_image_file(string $tmpPath, string $originalName = '', bool $isRemote = false): ?string
{
    if (!is_file($tmpPath)) {
        return null;
    }
    $size = filesize($tmpPath);
    if ($size === false || $size < 100 || $size > 15 * 1024 * 1024) {
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($tmpPath);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    if (!isset($allowed[$mime])) {
        return null;
    }
    $ext = $allowed[$mime];
    $info = @getimagesize($tmpPath);
    if ($info === false) {
        return null;
    }

    $dir = APP_ROOT . '/uploads/recipes';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $name = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $dir . '/' . $name;

    if ($mime === 'image/gif') {
        if (!@copy($tmpPath, $dest)) {
            return null;
        }
        return $name;
    }

    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($tmpPath),
        'image/png'  => @imagecreatefrompng($tmpPath),
        'image/webp' => @imagecreatefromwebp($tmpPath),
        default      => false,
    };
    if (!$src) {
        return null;
    }

    $maxW = 1600;
    $w = imagesx($src);
    $h = imagesy($src);
    if ($w > $maxW) {
        $newW = $maxW;
        $newH = (int) round($h * ($maxW / $w));
        $dst  = imagecreatetruecolor($newW, $newH);
        if ($mime === 'image/png' || $mime === 'image/webp') {
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            $transparent = imagecolorallocatealpha($dst, 255, 255, 255, 127);
            imagefilledrectangle($dst, 0, 0, $newW, $newH, $transparent);
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $w, $h);
    } else {
        $dst  = $src;
        $newW = $w;
        $newH = $h;
    }

    $ok = match ($mime) {
        'image/jpeg' => imagejpeg($dst, $dest, 86),
        'image/png'  => imagepng($dst, $dest, 8),
        'image/webp' => imagewebp($dst, $dest, 86),
        default      => false,
    };

    return $ok ? $name : null;
}

function upload_image(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        return null;
    }
    return store_image_file($file['tmp_name'], (string) ($file['name'] ?? ''));
}

function download_image(string $url): ?string
{
    if (!preg_match('~^https?://~i', $url)) {
        return null;
    }
    $tmp = tempnam(sys_get_temp_dir(), 'pmp');
    if ($tmp === false) {
        return null;
    }
    $fp = fopen($tmp, 'wb');
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_FILE           => $fp,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 4,
        CURLOPT_TIMEOUT        => 45,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_USERAGENT      => 'PimaipiResepi/1.0 (+https://pimaipi.my)',
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_MAXFILESIZE    => 15 * 1024 * 1024,
    ]);
    $ok   = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    fclose($fp);

    if (!$ok || $code < 200 || $code >= 300) {
        @unlink($tmp);
        return null;
    }
    $name = store_image_file($tmp, '', true);
    @unlink($tmp);
    return $name;
}

/* ---------------- JSON-LD ---------------- */

function build_recipe_jsonld(array $r): array
{
    $ingredients = recipe_ingredients($r);
    $steps       = recipe_steps($r);
    $data = [
        '@context'            => 'https://schema.org',
        '@type'               => 'Recipe',
        'name'                => $r['title'],
        'description'         => $r['excerpt'] ?: excerpt_text((string) $r['description'], 200),
        'image'               => [recipe_img($r)],
        'author'              => ['@type' => 'Organization', 'name' => setting('site_name', 'Pimaipi Resepi')],
        'publisher'           => ['@type' => 'Organization', 'name' => setting('site_name', 'Pimaipi Resepi')],
        'datePublished'       => date('c', strtotime((string) ($r['published_at'] ?: $r['created_at']))),
        'dateModified'        => date('c', strtotime((string) ($r['updated_at'] ?: $r['created_at']))),
        'prepTime'            => 'PT' . max(0, (int) $r['prep_minutes']) . 'M',
        'cookTime'            => 'PT' . max(0, (int) $r['cook_minutes']) . 'M',
        'totalTime'           => 'PT' . recipe_total_minutes($r) . 'M',
        'recipeYield'         => (int) $r['servings'] . ' hidangan',
        'recipeCategory'      => $r['category_name'] ?? 'Masakan Melayu',
        'recipeCuisine'       => $r['cuisine'] ?: 'Melayu',
        'keywords'            => $r['tags'] ?: '',
        'recipeIngredient'    => $ingredients,
        'recipeInstructions'  => array_map(fn ($s) => [
            '@type' => 'HowToStep',
            'name'  => $s['title'] ?: null,
            'text'  => $s['text'],
        ], $steps),
    ];
    if (!empty($r['calories'])) {
        $data['nutrition'] = ['@type' => 'NutritionInformation', 'calories' => (int) $r['calories'] . ' kcal'];
    }
    $avg = rating_avg($r);
    if ($avg > 0 && (int) $r['rating_count'] > 0) {
        $data['aggregateRating'] = [
            '@type'       => 'AggregateRating',
            'ratingValue' => $avg,
            'reviewCount' => (int) $r['rating_count'],
            'bestRating'  => 5,
            'worstRating' => 1,
        ];
    }
    if (!empty($r['video_url'])) {
        $data['video'] = ['@type' => 'VideoObject', 'name' => $r['title'], 'contentUrl' => $r['video_url']];
    }
    return $data;
}

function nav_active(string $needle): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    return str_contains($uri, $needle) ? ' is-active' : '';
}

function is_current(string $path): bool
{
    $current = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = parse_url(base_url(), PHP_URL_PATH) ?: '';
    if ($base !== '' && str_starts_with($current, $base)) {
        $current = substr($current, strlen($base));
    }
    $current = '/' . trim($current, '/');
    $path = '/' . trim($path, '/');
    if ($path === '/') {
        return $current === '/';
    }
    return $current === $path || str_starts_with($current, $path . '/');
}

function view_increment(int $recipeId): void
{
    try {
        db()->prepare('UPDATE recipes SET views = views + 1 WHERE id = ?')->execute([$recipeId]);
    } catch (Throwable $e) {
        // abaikan
    }
}
