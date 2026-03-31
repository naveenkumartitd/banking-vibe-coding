<?php
declare(strict_types=1);

require_once __DIR__ . '/../auth.php';

$pageTitle = $pageTitle ?? APP_NAME;
$loggedIn = is_logged_in();
$adminLoggedIn = is_admin_logged_in();
$styleVersion = (string) @filemtime(__DIR__ . '/../assets/style.css');
$bodyClass = $bodyClass ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css?v=<?= e($styleVersion !== '' ? $styleVersion : '1') ?>">
</head>
<body class="<?= e($bodyClass) ?>">
    <div class="bg-orb orb-1"></div>
    <div class="bg-orb orb-2"></div>

    <header class="topbar">
        <a class="brand" href="index.php">
            <img class="brand-logo" src="assets/logo.svg" alt="<?= e(APP_NAME) ?> logo">
            <span><?= e(APP_NAME) ?></span>
        </a>
        <button class="menu-toggle" id="menuToggle" type="button" aria-label="Toggle navigation" aria-expanded="false">
            <span></span>
            <span></span>
            <span></span>
        </button>
        <nav class="nav-links" id="topNavLinks">
            <?php if ($loggedIn): ?>
                <a href="dashboard.php">Dashboard</a>
                <a href="profile.php">Profile</a>
                <a href="transfer.php">Transfer</a>
                <a href="pay_bills.php">Pay Bills</a>
                <a href="statement.php">Statement</a>
                <a class="danger-link" href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
            <a href="admin.php">Admin</a>
            <?php if ($adminLoggedIn): ?>
                <a class="danger-link" href="admin_logout.php">Admin Logout</a>
            <?php endif; ?>
        </nav>
    </header>

    <main class="page-shell fade-in">
