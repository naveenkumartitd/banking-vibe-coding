<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$pageTitle = 'Banking App Home';
require __DIR__ . '/partials/header.php';
?>
<section class="split">
    <article class="panel hero">
        <span class="badge">Session Tracking + DB Connectivity</span>
        <h1>Smart Banking, Simple Transfer</h1>
        <p>
            This PHP banking application includes user registration, login, secure session handling,
            money transfer, and statement generation using MySQL.
        </p>
        <div class="actions">
            <a class="btn" href="register.php">Create Account</a>
            <a class="btn alt" href="login.php">Login</a>
        </div>
    </article>

    <article class="panel">
        <h3>Included Modules</h3>
        <ul>
            <li>Customer Registration with account number generation</li>
            <li>Login and Logout with PHP sessions</li>
            <li>Balance-protected amount transfer</li>
            <li>Transaction statement with sent/received entries</li>
        </ul>
    </article>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
