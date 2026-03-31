<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_login();

$user = current_user();
if (!$user) {
    set_flash_error('Session expired. Please login again.');
    redirect('login.php');
}

$pageTitle = 'Pay Bills';
require __DIR__ . '/partials/header.php';
?>
<section class="split">
    <article class="panel">
        <h2>Pay Bills</h2>
        <p class="muted">Bill payment module is being rolled out. Your core banking features are active.</p>

        <div class="stat-grid">
            <div class="stat">
                <div class="label">Available Balance</div>
                <div class="value">Rs <?= number_format((float) $user['balance'], 2) ?></div>
            </div>
            <div class="stat">
                <div class="label">Account Number</div>
                <div class="value"><?= e((string) $user['account_number']) ?></div>
            </div>
        </div>

        <div class="actions" style="margin-top: 14px;">
            <a class="btn" href="transfer.php">Transfer Instead</a>
            <a class="btn alt" href="dashboard.php">Back to Dashboard</a>
        </div>
    </article>

    <article class="panel">
        <h3>Coming Next</h3>
        <ul>
            <li>Electricity and water billers</li>
            <li>Mobile and broadband recharge</li>
            <li>Recurring bill auto-pay</li>
        </ul>
    </article>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
