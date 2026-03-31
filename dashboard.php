<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_login();

process_due_scheduled_transfers_for_user((int) $_SESSION['user_id']);

$user = current_user();
if (!$user) {
    set_flash_error('Session expired. Please login again.');
    redirect('login.php');
}

$stmt = db()->prepare('SELECT COUNT(*) AS total_tx FROM transactions WHERE sender_id = ? OR receiver_id = ?');
$stmt->bind_param('ii', $user['id'], $user['id']);
$stmt->execute();
$totalTx = (int) ($stmt->get_result()->fetch_assoc()['total_tx'] ?? 0);

$accountNumber = (string) $user['account_number'];
$maskedAccount = substr($accountNumber, 0, 2)
    . str_repeat('*', max(strlen($accountNumber) - 6, 0))
    . substr($accountNumber, -4);

$recentStmt = db()->prepare(
    'SELECT t.amount, t.note, t.created_at, t.sender_id,
            s.full_name AS sender_name,
            r.full_name AS receiver_name
     FROM transactions t
     INNER JOIN users s ON s.id = t.sender_id
     INNER JOIN users r ON r.id = t.receiver_id
     WHERE t.sender_id = ? OR t.receiver_id = ?
     ORDER BY t.created_at DESC
     LIMIT 5'
);
$recentStmt->bind_param('ii', $user['id'], $user['id']);
$recentStmt->execute();
$recentTransactions = $recentStmt->get_result();

$lastLogin = (string) ($_SESSION['last_login_at'] ?? date('Y-m-d H:i:s'));

$notifications = get_user_notifications((int) $user['id'], 6);

$virtualCardNumber = substr($accountNumber, 0, 2)
    . ' ' . substr($accountNumber, 2, 2)
    . '** **** '
    . substr($accountNumber, -4);
$virtualExpiry = date('m/y', strtotime('+3 years'));
$maskedCvv = '***';

$balanceText = 'Rs ' . number_format((float) $user['balance'], 2);

$pageTitle = 'Dashboard';
$bodyClass = 'dashboard-page';
require __DIR__ . '/partials/header.php';
?>
<section class="dashboard-shell">
    <div class="dashboard-head panel">
        <div>
            <p class="micro-tag">Premium Banking</p>
            <h2>Hello, <?= e($user['full_name']) ?></h2>
            <p class="muted">Track money flow, pay quickly, and monitor account security in one place.</p>
        </div>
        <div class="head-tools">
            <button id="themeToggle" class="icon-chip" type="button" aria-label="Toggle dark mode">
                <span class="chip-icon">◐</span>
                <span>Theme</span>
            </button>
            <a class="icon-chip" href="statement.php" aria-label="Open statement">
                <span class="chip-icon">▤</span>
                <span>Statement</span>
            </a>
        </div>
    </div>

    <div class="dashboard-grid">
        <article class="panel balance-card">
            <div class="card-top">
                <p class="card-title">Available Balance</p>
                <span class="status-dot">LIVE</span>
            </div>
            <h3 id="liveBalance" class="balance-value" data-balance-value="<?= e($balanceText) ?>"><?= e($balanceText) ?></h3>
            <p class="muted">Auto-refresh every 15 seconds</p>
        </article>

        <article class="panel account-card">
            <p class="card-title">Account</p>
            <h3><?= e($maskedAccount) ?></h3>
            <p class="muted">Primary Savings Account</p>
            <div class="stat-lite">
                <span>Total Transactions</span>
                <strong id="liveTxCount"><?= $totalTx ?></strong>
            </div>
        </article>

        <article class="panel virtual-card">
            <p class="card-title">Virtual Debit Card</p>
            <div class="vcard-chip"></div>
            <h3 class="vcard-number"><?= e($virtualCardNumber) ?></h3>
            <div class="vcard-row">
                <span><?= e(strtoupper((string) $user['full_name'])) ?></span>
                <span>Exp <?= e($virtualExpiry) ?></span>
                <span>CVV <?= e($maskedCvv) ?></span>
            </div>
        </article>

        <article class="panel quick-card">
            <p class="card-title">Quick Actions</p>
            <div class="quick-grid">
                <a class="quick-btn" href="transfer.php">
                    <span class="quick-ico">⇄</span>
                    <span>Transfer</span>
                </a>
                <a class="quick-btn" href="pay_bills.php">
                    <span class="quick-ico">¤</span>
                    <span>Pay Bills</span>
                </a>
                <a class="quick-btn" href="statement.php">
                    <span class="quick-ico">▦</span>
                    <span>Statement</span>
                </a>
                <a class="quick-btn danger" href="logout.php">
                    <span class="quick-ico">↩</span>
                    <span>Logout</span>
                </a>
            </div>
        </article>

        <article class="panel tx-card">
            <div class="card-top">
                <p class="card-title">Recent Transactions</p>
                <a class="mini-link" href="statement.php">View all</a>
            </div>
            <ul class="tx-list">
                <?php if ($recentTransactions->num_rows === 0): ?>
                    <li class="tx-item empty">No recent activity yet.</li>
                <?php else: ?>
                    <?php while ($tx = $recentTransactions->fetch_assoc()): ?>
                        <?php $isDebit = (int) $tx['sender_id'] === (int) $user['id']; ?>
                        <li class="tx-item">
                            <div>
                                <p class="tx-title"><?= e($isDebit ? 'Sent to ' . $tx['receiver_name'] : 'Received from ' . $tx['sender_name']) ?></p>
                                <p class="tx-time muted"><?= e((string) $tx['created_at']) ?></p>
                            </div>
                            <strong class="<?= $isDebit ? 'amount-negative' : 'amount-positive' ?>">
                                <?= $isDebit ? '-' : '+' ?> Rs <?= number_format((float) $tx['amount'], 2) ?>
                            </strong>
                        </li>
                    <?php endwhile; ?>
                <?php endif; ?>
            </ul>
        </article>

        <article class="panel security-card">
            <p class="card-title">Notifications & Security</p>
            <ul class="security-list">
                <li><span class="pill ok">Secure</span> Email OTP login enabled.</li>
                <li><span class="pill info">Last Login</span> <?= e($lastLogin) ?></li>
                <li><span class="pill warn">Alert</span> No unusual activity detected in the last 24h.</li>
                <?php if (count($notifications) === 0): ?>
                    <li><span class="pill info">Info</span> No new notifications.</li>
                <?php else: ?>
                    <?php foreach ($notifications as $n): ?>
                        <li>
                            <span class="pill info"><?= e(ucfirst((string) $n['type'])) ?></span>
                            <?= e((string) $n['title']) ?>: <?= e((string) $n['message']) ?>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </article>
    </div>

    <nav class="mobile-nav" aria-label="Mobile navigation">
        <a class="active" href="dashboard.php"><span>⌂</span><small>Home</small></a>
        <a href="transfer.php"><span>⇄</span><small>Transfer</small></a>
        <a href="statement.php"><span>▦</span><small>Statement</small></a>
        <a href="logout.php"><span>↩</span><small>Logout</small></a>
    </nav>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
