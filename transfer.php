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

$errors = [];
$success = flash_success();
$old = [
    'receiver_account' => '',
    'amount' => '',
    'note' => '',
    'transfer_mode' => 'instant',
    'schedule_at' => '',
    'recurrence' => 'none',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['receiver_account'] = strtoupper(trim((string) ($_POST['receiver_account'] ?? '')));
    $old['amount'] = trim((string) ($_POST['amount'] ?? ''));
    $old['note'] = trim((string) ($_POST['note'] ?? ''));
    $old['transfer_mode'] = trim((string) ($_POST['transfer_mode'] ?? 'instant'));
    $old['schedule_at'] = trim((string) ($_POST['schedule_at'] ?? ''));
    $old['recurrence'] = trim((string) ($_POST['recurrence'] ?? 'none'));

    $amount = (float) $old['amount'];

    if ($old['receiver_account'] === '') {
        $errors[] = 'Receiver account number is required.';
    }

    if (!is_numeric($old['amount']) || $amount <= 0) {
        $errors[] = 'Enter a valid transfer amount.';
    }

    if ($old['receiver_account'] === $user['account_number']) {
        $errors[] = 'Cannot transfer to your own account.';
    }

    if (!in_array($old['transfer_mode'], ['instant', 'scheduled'], true)) {
        $errors[] = 'Invalid transfer mode selected.';
    }

    if ($old['transfer_mode'] === 'scheduled') {
        if ($old['schedule_at'] === '' || strtotime($old['schedule_at']) === false) {
            $errors[] = 'Select a valid schedule date and time.';
        } elseif (strtotime($old['schedule_at']) <= time()) {
            $errors[] = 'Scheduled time must be in the future.';
        }

        if (!in_array($old['recurrence'], ['none', 'daily', 'weekly', 'monthly'], true)) {
            $errors[] = 'Invalid recurrence option.';
        }
    }

    if (!$errors) {
        if ($old['transfer_mode'] === 'instant') {
            $run = transfer_funds((int) $user['id'], $old['receiver_account'], $amount, $old['note']);
            if (!($run['ok'] ?? false)) {
                $errors[] = (string) ($run['message'] ?? 'Transfer failed due to a server error. Try again.');
            } else {
                set_flash_success((string) $run['message']);
                redirect('statement.php');
            }
        } else {
            $receiverStmt = db()->prepare('SELECT id FROM users WHERE account_number = ? LIMIT 1');
            $receiverStmt->bind_param('s', $old['receiver_account']);
            $receiverStmt->execute();
            $receiver = $receiverStmt->get_result()->fetch_assoc();

            if (!$receiver) {
                $errors[] = 'Receiver account not found.';
            } else {
                $scheduleAt = date('Y-m-d H:i:s', strtotime($old['schedule_at']));
                $note = $old['note'] !== '' ? $old['note'] : null;
                $insert = db()->prepare(
                    'INSERT INTO scheduled_transfers (sender_id, receiver_id, amount, note, recurrence, next_run_at, status) VALUES (?, ?, ?, ?, ?, ?, "pending")'
                );
                $insert->bind_param('iidsss', $user['id'], $receiver['id'], $amount, $note, $old['recurrence'], $scheduleAt);
                $insert->execute();

                notify_user((int) $user['id'], 'schedule', 'Transfer Scheduled', 'Rs ' . number_format($amount, 2) . ' scheduled for ' . $scheduleAt . '.');
                set_flash_success('Scheduled transfer saved successfully.');
                redirect('statement.php');
            }
        }
    }
}

$pageTitle = 'Amount Transfer';
require __DIR__ . '/partials/header.php';
?>
<section class="split">
    <article class="panel">
        <h2>Transfer Amount</h2>
        <p class="muted">Transfer securely using receiver account number.</p>

        <?php if ($success): ?>
            <div class="flash success"><?= e($success) ?></div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="flash error"><?= e($error) ?></div>
        <?php endforeach; ?>

        <form id="transferForm" method="post" autocomplete="off">
            <div>
                <label for="receiver_account">Receiver Account Number</label>
                <input id="receiver_account" name="receiver_account" value="<?= e($old['receiver_account']) ?>" required>
            </div>

            <div>
                <label for="amount">Amount</label>
                <input id="amount" name="amount" type="number" min="0.01" step="0.01" value="<?= e($old['amount']) ?>" required>
            </div>

            <div>
                <label for="note">Note (Optional)</label>
                <textarea id="note" name="note" placeholder="Reason for transfer"><?= e($old['note']) ?></textarea>
            </div>

            <div class="row-2">
                <div>
                    <label for="transfer_mode">Transfer Type</label>
                    <select id="transfer_mode" name="transfer_mode">
                        <option value="instant" <?= $old['transfer_mode'] === 'instant' ? 'selected' : '' ?>>Instant</option>
                        <option value="scheduled" <?= $old['transfer_mode'] === 'scheduled' ? 'selected' : '' ?>>Scheduled / Recurring</option>
                    </select>
                </div>
                <div>
                    <label for="recurrence">Recurrence</label>
                    <select id="recurrence" name="recurrence">
                        <option value="none" <?= $old['recurrence'] === 'none' ? 'selected' : '' ?>>One Time</option>
                        <option value="daily" <?= $old['recurrence'] === 'daily' ? 'selected' : '' ?>>Daily</option>
                        <option value="weekly" <?= $old['recurrence'] === 'weekly' ? 'selected' : '' ?>>Weekly</option>
                        <option value="monthly" <?= $old['recurrence'] === 'monthly' ? 'selected' : '' ?>>Monthly</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="schedule_at">Schedule Date & Time</label>
                <input id="schedule_at" name="schedule_at" type="datetime-local" value="<?= e($old['schedule_at']) ?>">
                <p class="muted">For instant transfers, this can be left empty.</p>
            </div>

            <button class="btn" type="submit">Send Money</button>
        </form>
    </article>

    <article class="panel">
        <h3>Your Account</h3>
        <div class="stat-grid">
            <div class="stat">
                <div class="label">From Account</div>
                <div class="value"><?= e($user['account_number']) ?></div>
            </div>
            <div class="stat">
                <div class="label">Available Balance</div>
                <div class="value">Rs <?= number_format((float) $user['balance'], 2) ?></div>
            </div>
        </div>
    </article>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
