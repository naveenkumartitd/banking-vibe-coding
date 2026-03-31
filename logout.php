<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

clear_pending_login();
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

session_start();
set_flash_success('You have logged out successfully.');
redirect('login.php');
