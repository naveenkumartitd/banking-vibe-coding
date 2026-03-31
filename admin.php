<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string) ($_POST['action'] ?? '') === 'login') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (admin_credentials_valid($username, $password)) {
        session_regenerate_id(true);
        $_SESSION['admin_auth'] = true;
        $_SESSION['admin_user'] = $username;
        set_admin_flash_success('Admin login successful.');
        redirect('admin.php');
    }

    set_admin_flash_error('Invalid admin credentials.');
    redirect('admin.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && is_admin_logged_in()) {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'add_user') {
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $dob = trim((string) ($_POST['dob'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $openingBalanceRaw = trim((string) ($_POST['opening_balance'] ?? '0'));
        $openingBalance = (float) $openingBalanceRaw;
        $errors = [];

        if (mb_strlen($fullName) < 3) {
            $errors[] = 'Full name must have at least 3 characters.';
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email.';
        }

        if (!preg_match('/^[0-9]{10,15}$/', $phone)) {
            $errors[] = 'Phone number must contain 10 to 15 digits.';
        }

        if ($dob === '' || strtotime($dob) === false) {
            $errors[] = 'Date of birth is required.';
        } elseif (strtotime($dob) > time()) {
            $errors[] = 'Date of birth cannot be in the future.';
        }

        if (strlen($password) < 6) {
            $errors[] = 'Password must be at least 6 characters.';
        }

        if (!is_numeric($openingBalanceRaw) || $openingBalance < 0) {
            $errors[] = 'Opening balance must be a non-negative value.';
        }

        if ($errors) {
            set_admin_flash_error(implode(' ', $errors));
            redirect('admin.php');
        }

        $conn = db();
        $check = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->bind_param('s', $email);
        $check->execute();

        if ($check->get_result()->fetch_assoc()) {
            set_admin_flash_error('Email already exists.');
            redirect('admin.php');
        }

        $username = generate_username($conn, $fullName);
        $accountNumber = generate_account_number($conn);
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $insert = $conn->prepare(
            'INSERT INTO users (full_name, username, email, phone, dob, password_hash, account_number, balance)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insert->bind_param('sssssssd', $fullName, $username, $email, $phone, $dob, $hash, $accountNumber, $openingBalance);
        $insert->execute();

        $mailResult = send_account_username_email($email, $fullName, $username);
        if (!($mailResult['ok'] ?? false)) {
            set_admin_flash_success('Account created. Username: ' . $username . '. Email notification failed: ' . ($mailResult['message'] ?? 'Unknown error.'));
            redirect('admin.php');
        }

        set_admin_flash_success('Account created successfully. Username sent by email: ' . $username);
        redirect('admin.php');
    }

    if ($action === 'delete_user') {
        $userId = (int) ($_POST['user_id'] ?? 0);
        if ($userId <= 0) {
            set_admin_flash_error('Invalid user ID for delete action.');
            redirect('admin.php');
        }

        $delete = db()->prepare('DELETE FROM users WHERE id = ? LIMIT 1');
        $delete->bind_param('i', $userId);
        $delete->execute();

        if ($delete->affected_rows > 0) {
            set_admin_flash_success('Account deleted successfully.');
        } else {
            set_admin_flash_error('User not found or already deleted.');
        }
        redirect('admin.php');
    }
}

$pageTitle = 'Admin Panel';
require __DIR__ . '/partials/header.php';

$adminError = admin_flash_error();
$adminSuccess = admin_flash_success();

if (!is_admin_logged_in()):
?>
<section class="panel" style="max-width: 520px; margin-inline: auto;">
    <h2>Admin Access</h2>
    <p class="muted">Login as administrator to view all users and transactions.</p>

    <?php if ($adminError): ?>
        <div class="flash error"><?= e($adminError) ?></div>
    <?php endif; ?>

    <?php if ($adminSuccess): ?>
        <div class="flash success"><?= e($adminSuccess) ?></div>
    <?php endif; ?>

    <form method="post" autocomplete="off">
        <input type="hidden" name="action" value="login">

        <div>
            <label for="username">Admin Username</label>
            <input id="username" name="username" required>
        </div>

        <div>
            <label for="admin_password">Admin Password</label>
            <div class="row-2" style="grid-template-columns: 1fr auto; align-items: center;">
                <input id="admin_password" name="password" type="password" required>
                <button class="btn alt" type="button" data-password-toggle="admin_password">Show</button>
            </div>
        </div>

        <button class="btn" type="submit">Login as Admin</button>
    </form>
</section>
<?php
require __DIR__ . '/partials/footer.php';
exit;
endif;

$conn = db();

$userCountResult = $conn->query('SELECT COUNT(*) AS total_users FROM users');
$totalUsers = (int) ($userCountResult->fetch_assoc()['total_users'] ?? 0);

$txCountResult = $conn->query('SELECT COUNT(*) AS total_transactions FROM transactions');
$totalTransactions = (int) ($txCountResult->fetch_assoc()['total_transactions'] ?? 0);

$sumResult = $conn->query('SELECT COALESCE(SUM(amount), 0) AS total_amount FROM transactions');
$totalTransferAmount = (float) ($sumResult->fetch_assoc()['total_amount'] ?? 0.0);

$users = $conn->query(
    'SELECT id, full_name, username, email, phone, dob, account_number, balance, created_at
     FROM users
     ORDER BY created_at DESC'
);

$transactions = $conn->query(
    'SELECT t.id, t.amount, t.note, t.created_at,
            s.full_name AS sender_name, s.account_number AS sender_account,
            r.full_name AS receiver_name, r.account_number AS receiver_account
     FROM transactions t
     INNER JOIN users s ON s.id = t.sender_id
     INNER JOIN users r ON r.id = t.receiver_id
     ORDER BY t.created_at DESC'
);
?>
<section class="panel">
    <h2>Admin Dashboard</h2>
    <p class="muted">Complete visibility across users and transfer activity.</p>

    <?php if ($adminError): ?>
        <div class="flash error"><?= e($adminError) ?></div>
    <?php endif; ?>

    <?php if ($adminSuccess): ?>
        <div class="flash success"><?= e($adminSuccess) ?></div>
    <?php endif; ?>

    <div class="stat-grid" style="margin-bottom: 18px;">
        <div class="stat">
            <div class="label">Total Users</div>
            <div class="value"><?= $totalUsers ?></div>
        </div>
        <div class="stat">
            <div class="label">Total Transactions</div>
            <div class="value"><?= $totalTransactions ?></div>
        </div>
        <div class="stat">
            <div class="label">Transferred Volume</div>
            <div class="value">Rs <?= number_format($totalTransferAmount, 2) ?></div>
        </div>
    </div>

    <div class="actions" style="margin-bottom: 10px;">
        <a class="btn alt" href="admin.php">Refresh</a>
        <a class="btn" href="admin_logout.php">Admin Logout</a>
    </div>
</section>

<section class="panel" style="margin-top: 20px;">
    <h3>Add New Account</h3>
    <p class="muted">Create customer account from admin panel. Username is auto-generated and emailed.</p>
    <form method="post" autocomplete="off">
        <input type="hidden" name="action" value="add_user">

        <div class="row-2">
            <div>
                <label for="full_name">Full Name</label>
                <input id="full_name" name="full_name" type="text" required>
            </div>
            <div>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" required>
            </div>
        </div>

        <div class="row-2">
            <div>
                <label for="phone">Phone</label>
                <input id="phone" name="phone" type="tel" required>
            </div>
            <div>
                <label for="dob">Date of Birth</label>
                <input id="dob" name="dob" type="date" required>
            </div>
        </div>

        <div class="row-2">
            <div>
                <label for="password">Temporary Password</label>
                <input id="password" name="password" type="text" minlength="6" required>
            </div>
            <div>
                <label for="opening_balance">Opening Balance</label>
                <input id="opening_balance" name="opening_balance" type="number" min="0" step="0.01" value="0" required>
            </div>
        </div>

        <button class="btn" type="submit">Create Account</button>
    </form>
</section>

<section class="panel" style="margin-top: 20px;">
    <h3>All Users</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>DOB</th>
                    <th>Account Number</th>
                    <th>Balance</th>
                    <th>Joined At</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users->num_rows === 0): ?>
                    <tr><td colspan="10" class="muted">No users found.</td></tr>
                <?php else: ?>
                    <?php while ($row = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int) $row['id'] ?></td>
                            <td><?= e((string) $row['full_name']) ?></td>
                            <td><?= e((string) ($row['username'] ?? '-')) ?></td>
                            <td><?= e((string) $row['email']) ?></td>
                            <td><?= e((string) $row['phone']) ?></td>
                            <td><?= e((string) ($row['dob'] ?? '-')) ?></td>
                            <td><?= e((string) $row['account_number']) ?></td>
                            <td>Rs <?= number_format((float) $row['balance'], 2) ?></td>
                            <td><?= e((string) $row['created_at']) ?></td>
                            <td>
                                <form method="post" onsubmit="return confirm('Delete this account?');">
                                    <input type="hidden" name="action" value="delete_user">
                                    <input type="hidden" name="user_id" value="<?= (int) $row['id'] ?>">
                                    <button class="btn alt" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="panel" style="margin-top: 20px;">
    <h3>All Transactions</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Tx ID</th>
                    <th>Date</th>
                    <th>Sender</th>
                    <th>Receiver</th>
                    <th>Amount</th>
                    <th>Note</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($transactions->num_rows === 0): ?>
                    <tr><td colspan="6" class="muted">No transactions found.</td></tr>
                <?php else: ?>
                    <?php while ($tx = $transactions->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int) $tx['id'] ?></td>
                            <td><?= e((string) $tx['created_at']) ?></td>
                            <td><?= e($tx['sender_name'] . ' (' . $tx['sender_account'] . ')') ?></td>
                            <td><?= e($tx['receiver_name'] . ' (' . $tx['receiver_account'] . ')') ?></td>
                            <td>Rs <?= number_format((float) $tx['amount'], 2) ?></td>
                            <td><?= e((string) ($tx['note'] ?? '-')) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
