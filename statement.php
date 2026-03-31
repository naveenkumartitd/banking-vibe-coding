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

$success = flash_success();
$filters = [
    'type' => (string) ($_GET['type'] ?? 'all'),
    'from' => (string) ($_GET['from'] ?? ''),
    'to' => (string) ($_GET['to'] ?? ''),
    'search' => trim((string) ($_GET['search'] ?? '')),
];

$sql = 'SELECT t.id, t.sender_id, t.receiver_id, t.amount, t.note, t.created_at,
               s.account_number AS sender_account, s.full_name AS sender_name,
               r.account_number AS receiver_account, r.full_name AS receiver_name
        FROM transactions t
        INNER JOIN users s ON s.id = t.sender_id
        INNER JOIN users r ON r.id = t.receiver_id
        WHERE (t.sender_id = ? OR t.receiver_id = ?)';

$types = 'ii';
$params = [$user['id'], $user['id']];

if ($filters['type'] === 'sent') {
    $sql .= ' AND t.sender_id = ?';
    $types .= 'i';
    $params[] = $user['id'];
} elseif ($filters['type'] === 'received') {
    $sql .= ' AND t.receiver_id = ?';
    $types .= 'i';
    $params[] = $user['id'];
}

if ($filters['from'] !== '' && strtotime($filters['from']) !== false) {
    $sql .= ' AND DATE(t.created_at) >= ?';
    $types .= 's';
    $params[] = $filters['from'];
}

if ($filters['to'] !== '' && strtotime($filters['to']) !== false) {
    $sql .= ' AND DATE(t.created_at) <= ?';
    $types .= 's';
    $params[] = $filters['to'];
}

if ($filters['search'] !== '') {
    $sql .= ' AND (t.note LIKE ? OR s.full_name LIKE ? OR r.full_name LIKE ? OR s.account_number LIKE ? OR r.account_number LIKE ?)';
    $types .= 'sssss';
    $searchLike = '%' . $filters['search'] . '%';
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
    $params[] = $searchLike;
}

$sql .= ' ORDER BY t.created_at DESC';

$stmt = db()->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$rows = [];
while ($r = $result->fetch_assoc()) {
    $rows[] = $r;
}

$statementExport = [];
foreach ($rows as $tx) {
    $isSent = (int) $tx['sender_id'] === (int) $user['id'];
    $statementExport[] = [
        'date' => (string) $tx['created_at'],
        'type' => $isSent ? 'Sent' : 'Received',
        'from' => $tx['sender_name'] . ' (' . $tx['sender_account'] . ')',
        'to' => $tx['receiver_name'] . ' (' . $tx['receiver_account'] . ')',
        'amount' => ($isSent ? '-' : '+') . ' Rs ' . number_format((float) $tx['amount'], 2),
        'note' => (string) ($tx['note'] ?? '-'),
    ];
}

$statementJson = json_encode($statementExport, JSON_UNESCAPED_SLASHES);

$pageTitle = 'Statement';
require __DIR__ . '/partials/header.php';
?>
<section class="panel">
    <h2>Transaction Statement</h2>
    <p class="muted">All incoming and outgoing transfers for your account.</p>

    <?php if ($success): ?>
        <div class="flash success"><?= e($success) ?></div>
    <?php endif; ?>

    <form method="get" class="panel" style="padding: 14px; margin-bottom: 14px;">
        <div class="row-2">
            <div>
                <label for="type">Type</label>
                <select id="type" name="type">
                    <option value="all" <?= $filters['type'] === 'all' ? 'selected' : '' ?>>All</option>
                    <option value="sent" <?= $filters['type'] === 'sent' ? 'selected' : '' ?>>Sent</option>
                    <option value="received" <?= $filters['type'] === 'received' ? 'selected' : '' ?>>Received</option>
                </select>
            </div>
            <div>
                <label for="search">Search</label>
                <input id="search" name="search" value="<?= e($filters['search']) ?>" placeholder="Name, account, note">
            </div>
        </div>
        <div class="row-2">
            <div>
                <label for="from">From Date</label>
                <input id="from" name="from" type="date" value="<?= e($filters['from']) ?>">
            </div>
            <div>
                <label for="to">To Date</label>
                <input id="to" name="to" type="date" value="<?= e($filters['to']) ?>">
            </div>
        </div>
        <div class="actions">
            <button class="btn" type="submit">Apply Filters</button>
            <a class="btn alt" href="statement.php">Reset</a>
            <button class="btn alt" id="downloadStatementPdf" type="button">Download PDF</button>
        </div>
    </form>

    <div class="table-wrap">
        <table id="statementTable" data-statement='<?= e((string) $statementJson) ?>'>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Type</th>
                    <th>From</th>
                    <th>To</th>
                    <th>Amount</th>
                    <th>Note</th>
                </tr>
            </thead>
            <tbody>
            <?php if (count($rows) === 0): ?>
                <tr>
                    <td colspan="6" class="muted">No transactions yet.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $tx): ?>
                    <?php $isSent = (int) $tx['sender_id'] === (int) $user['id']; ?>
                    <tr>
                        <td><?= e((string) $tx['created_at']) ?></td>
                        <td><?= $isSent ? 'Sent' : 'Received' ?></td>
                        <td><?= e($tx['sender_name'] . ' (' . $tx['sender_account'] . ')') ?></td>
                        <td><?= e($tx['receiver_name'] . ' (' . $tx['receiver_account'] . ')') ?></td>
                        <td class="<?= $isSent ? 'amount-negative' : 'amount-positive' ?>">
                            <?= $isSent ? '-' : '+' ?> Rs <?= number_format((float) $tx['amount'], 2) ?>
                        </td>
                        <td><?= e((string) ($tx['note'] ?? '-')) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<script src="https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jspdf-autotable@3.8.2/dist/jspdf.plugin.autotable.min.js"></script>
<?php require __DIR__ . '/partials/footer.php'; ?>
