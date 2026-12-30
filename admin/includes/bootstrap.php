<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';

$admin = current_admin();
if ($admin === null) {
    $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '/admin/';
    flash('error', 'Sila log masuk untuk meneruskan.');
    redirect('admin/login.php');
}

$adminBase = url('admin');
