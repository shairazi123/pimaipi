<?php
declare(strict_types=1);

/**
 * Salin fail ini kepada config/config.local.php dan isi nilai sebenar.
 * config/config.local.php tidak akan dijejak oleh Git.
 */

define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'pimaipi_resepi');
define('DB_USER', 'pimaipi_user');
define('DB_PASS', '');

// Digunakan hanya oleh install.php (akaun MySQL yang boleh CREATE DATABASE / USER).
define('ROOT_DB_USER', 'root');
define('ROOT_DB_PASS', '');

// Pilihan: aktifkan untuk paparan ralat semasa membangun.
// define('APP_DEBUG', true);
