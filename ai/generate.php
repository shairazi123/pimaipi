<?php
/**
 * Penjana resepi AI — untuk cron / Windows Task Scheduler.
 *
 * Penggunaan:
 *   php ai/generate.php
 *   php ai/generate.php --draft
 *   php ai/generate.php --no-image
 *   php ai/generate.php --force
 *
 * Pilihan:
 *   --draft      Simpan sebagai draf walaupun auto-terbit dihidupkan.
 *   --no-image   Jangan jana gambar.
 *   --force      Jalankan walaupun automasi dimatikan (kunci API masih diperlukan).
 *   --quiet      Kurangkan output.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit("Akses ditolak. Skrip ini hanya boleh dijalankan dari baris arahan.\n");
}

require_once __DIR__ . '/lib.php';

$options = [
    'type'     => 'auto',
    'draft'    => false,
    'no_image' => false,
    'force'    => false,
    'keyword'  => '',
];
$quiet = false;

$keywordNext = false;
foreach (array_slice($argv ?? [], 1) as $arg) {
    if ($keywordNext) {
        $options['keyword'] = trim($arg);
        $keywordNext = false;
        continue;
    }
    if ($arg === '--keyword') {
        $keywordNext = true;
        continue;
    }
    if (str_starts_with($arg, '--keyword=')) {
        $options['keyword'] = trim(substr($arg, strlen('--keyword=')));
        continue;
    }
    switch ($arg) {
        case '--draft':
            $options['draft'] = true;
            break;
        case '--no-image':
            $options['no_image'] = true;
            break;
        case '--force':
            $options['force'] = true;
            break;
        case '--quiet':
        case '-q':
            $quiet = true;
            break;
        case '--help':
        case '-h':
            $quiet = true;
            echo "Penggunaan: php ai/generate.php [--draft] [--no-image] [--force] [--quiet]\n";
            exit(0);
        default:
            fwrite(STDERR, "Pilihan tidak dikenali: {$arg}\n");
            exit(2);
    }
}

$log = static function (string $message) use ($quiet): void {
    if (!$quiet) {
        echo '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
    }
};

$log('Memulakan penjanaan resepi AI…');

try {
    $result = ai_generate_recipe($options);
    $log('Selesai: ' . $result['message']);
    if (!$quiet) {
        echo '  ID      : ' . $result['id'] . PHP_EOL;
        echo '  Status  : ' . $result['status'] . PHP_EOL;
        echo '  URL     : ' . url('resepi/' . $result['slug']) . PHP_EOL;
        echo '  Gambar  : ' . ($result['image'] ? 'ya' : 'tiada') . PHP_EOL;
    }
    exit(0);
} catch (Throwable $e) {
    $log('RALAT: ' . $e->getMessage());
    exit(1);
}
