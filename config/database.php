<?php
declare(strict_types=1);

/**
 * Sambungan PDO tunggal untuk seluruh aplikasi.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET time_zone = '+08:00'");
    } catch (PDOException $e) {
        error_log('DB connection failed: ' . $e->getMessage());
        http_response_code(500);
        if (PHP_SAPI === 'cli') {
            fwrite(STDERR, "Sambungan pangkalan data gagal: " . $e->getMessage() . PHP_EOL);
            exit(1);
        }
        exit('Maaf, laman sedang mengalami masalah sambungan pangkalan data.');
    }

    return $pdo;
}
