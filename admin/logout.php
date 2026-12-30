<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';

logout_admin();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
flash('success', 'Anda telah log keluar. Jumpa lagi!');
redirect('admin/login.php');
