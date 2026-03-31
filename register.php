<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$maxDob = date('Y-m-d', strtotime('-18 years'));
$old = [
    'full_name' => '',
    'email' => '',
    'phone' => '',
    'dob' => '',
    'opening_balance' => '1000',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $old['email'] = trim((string) ($_POST['email'] ?? ''));
    $old['phone'] = trim((string) ($_POST['phone'] ?? ''));
    $old['dob'] = trim((string) ($_POST['dob'] ?? ''));
    $old['opening_balance'] = trim((string) ($_POST['opening_balance'] ?? '1000'));

    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
    $openingBalance = (float) $old['opening_balance'];

    if (mb_strlen($old['full_name']) < 3 || !preg_match('/^[a-zA-Z ]+$/', $old['full_name'])) {
        $errors[] = 'Full name must be at least 3 characters and contain only letters/spaces.';
    }

    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }

    if (!preg_match('/^[0-9]{10}$/', $old['phone'])) {
        $errors[] = 'Phone number must contain exactly 10 digits.';
    }

    if ($old['dob'] === '' || strtotime($old['dob']) === false) {
        $errors[] = 'Date of birth is required.';
    } elseif (strtotime($old['dob']) > strtotime($maxDob)) {
        $errors[] = 'Age must be at least 18 years.';
    }

    if (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/', $password)) {
        $errors[] = 'Password must be 8+ chars with upper, lower, number, and special character.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Password and confirm password must match.';
    }

    if (!is_numeric($old['opening_balance']) || $openingBalance < 0) {
        $errors[] = 'Opening balance must be a non-negative amount.';
    }

    if (!$errors) {
        $conn = db();

        $check = $conn->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->bind_param('s', $old['email']);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $errors[] = 'Email is already registered. Please login.';
        } else {
            $accountNumber = generate_account_number($conn);
            $username = generate_username($conn, $old['full_name']);
            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                'INSERT INTO users (full_name, username, email, phone, dob, password_hash, account_number, balance) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->bind_param(
                'sssssssd',
                $old['full_name'],
                $username,
                $old['email'],
                $old['phone'],
                $old['dob'],
                $hash,
                $accountNumber,
                $openingBalance
            );
            $stmt->execute();

            $mailResult = send_account_username_email($old['email'], $old['full_name'], $username);
            if (!($mailResult['ok'] ?? false)) {
                set_flash_success('Registration complete. Username: ' . $username . '. Email notification failed: ' . ($mailResult['message'] ?? 'Unknown mail error.') . '');
                redirect('login.php');
            }

            set_flash_success('Registration complete. Your username was sent to email. Username: ' . $username);
            redirect('login.php');
        }
    }
}

$pageTitle = 'Register';
require __DIR__ . '/partials/header.php';
?>
<section class="panel" style="max-width: 620px; margin-inline: auto;">
    <h2>Create New Account</h2>
    <p class="muted">Set up your account to start secure money transfers.</p>

    <?php foreach ($errors as $error): ?>
        <div class="flash error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form id="registerForm" method="post" autocomplete="off" novalidate>
        <div>
            <label for="full_name">Full Name</label>
            <input id="full_name" name="full_name" type="text" value="<?= e($old['full_name']) ?>" minlength="3" maxlength="80" pattern="[A-Za-z ]+" required>
        </div>

        <div class="row-2">
            <div>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="<?= e($old['email']) ?>" required>
            </div>
            <div>
                <label for="phone">Phone</label>
                <input id="phone" name="phone" type="tel" inputmode="numeric" maxlength="10" pattern="[0-9]{10}" value="<?= e($old['phone']) ?>" required>
            </div>
        </div>

        <div>
            <label for="dob">Date of Birth</label>
            <input id="dob" name="dob" type="date" max="<?= e($maxDob) ?>" value="<?= e($old['dob']) ?>" required>
        </div>

        <div class="row-2">
            <div>
                <label for="password">Password</label>
                <input id="password" name="password" type="password" minlength="8" pattern="(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9]).{8,}" title="8+ chars with upper, lower, number, and special character" required>
            </div>
            <div>
                <label for="confirm_password">Confirm Password</label>
                <input id="confirm_password" name="confirm_password" type="password" required>
            </div>
        </div>

        <div>
            <label for="opening_balance">Opening Balance</label>
            <input id="opening_balance" name="opening_balance" type="number" min="0" step="0.01" value="<?= e($old['opening_balance']) ?>" required>
        </div>

        <button class="btn" type="submit">Register</button>
    </form>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
