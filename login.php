<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

$errors = [];
$identity = '';
$success = flash_success();
$errorFlash = flash_error();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identity = trim((string) ($_POST['identity'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if ($identity === '') {
        $errors[] = 'Enter your email or username.';
    }

    if ($password === '') {
        $errors[] = 'Password is required.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT id, full_name, email, password_hash, failed_login_attempts, locked_until FROM users WHERE email = ? OR username = ? LIMIT 1');
        $stmt->bind_param('ss', $identity, $identity);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && is_user_locked($user)) {
            $errors[] = 'Account is temporarily locked. Try again in ' . remaining_lock_minutes($user) . ' minute(s).';
        } elseif (!$user || !password_verify($password, $user['password_hash'])) {
            if ($user) {
                $attempts = (int) $user['failed_login_attempts'] + 1;

                if ($attempts >= 5) {
                    $lock = db()->prepare('UPDATE users SET failed_login_attempts = 0, locked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id = ?');
                    $lock->bind_param('i', $user['id']);
                    $lock->execute();
                    notify_user((int) $user['id'], 'security', 'Account Locked', 'Multiple failed login attempts detected. Account locked for 15 minutes.');
                    $errors[] = 'Too many failed attempts. Account locked for 15 minutes.';
                } else {
                    $fail = db()->prepare('UPDATE users SET failed_login_attempts = ? WHERE id = ?');
                    $fail->bind_param('ii', $attempts, $user['id']);
                    $fail->execute();
                    $errors[] = 'Invalid email/username or password. Attempt ' . $attempts . ' of 5.';
                }
            } else {
                $errors[] = 'Invalid email/username or password.';
            }
        } else {
            $reset = db()->prepare('UPDATE users SET failed_login_attempts = 0, locked_until = NULL WHERE id = ?');
            $reset->bind_param('i', $user['id']);
            $reset->execute();

            set_pending_login((int) $user['id'], (string) $user['full_name'], (string) $user['email']);

            $otpSend = send_login_otp((int) $user['id'], (string) $user['email']);
            if (!($otpSend['ok'] ?? false)) {
                clear_pending_login();
                $errors[] = (string) ($otpSend['message'] ?? 'Unable to send OTP email. Please try again later.');
            } else {
                $_SESSION['pending_otp_expires_at'] = (string) ($otpSend['expiresAt'] ?? '');
                set_flash_success('OTP sent to your email. Please verify to complete login.');
                redirect('otp_verify.php');
            }
        }
    }
}

$pageTitle = 'Login';
require __DIR__ . '/partials/header.php';
?>
<section class="panel" style="max-width: 520px; margin-inline: auto;">
    <h2>Welcome Back</h2>
    <p class="muted">Step 1: Enter email or username + password. Step 2: Verify OTP sent to your email.</p>

    <?php if ($success): ?>
        <div class="flash success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($errorFlash): ?>
        <div class="flash error"><?= e($errorFlash) ?></div>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <div class="flash error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post" autocomplete="off">
        <div>
            <label for="identity">Email or Username</label>
            <input id="identity" name="identity" type="text" value="<?= e($identity) ?>" required>
        </div>

        <div>
            <label for="password">Password</label>
            <div class="row-2" style="grid-template-columns: 1fr auto; align-items: center;">
                <input id="password" name="password" type="password" required>
                <button class="btn alt" type="button" data-password-toggle="password">Show</button>
            </div>
        </div>

        <button class="btn" type="submit">Login</button>
    </form>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
