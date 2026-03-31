<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

unset($_SESSION['admin_auth'], $_SESSION['admin_user']);
set_admin_flash_success('Admin logged out successfully.');
redirect('admin.php');

