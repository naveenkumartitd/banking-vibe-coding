<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

if (!has_pending_login()) {
    set_flash_error('Login session not found. Please login again.');
    redirect('login.php');
}

$errors = [];
$success = flash_success();
$pendingEmail = (string) $_SESSION['pending_user_email'];
$otpExpiry = (string) ($_SESSION['pending_otp_expires_at'] ?? '');
$maskedEmail = preg_replace('/(^.).*(@.*$)/', '$1***$2', $pendingEmail) ?: $pendingEmail;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? 'verify');

    if ($action === 'resend') {
        $otpSend = send_login_otp((int) $_SESSION['pending_user_id'], $pendingEmail);
        if (($otpSend['ok'] ?? false)) {
            $_SESSION['pending_otp_expires_at'] = (string) ($otpSend['expiresAt'] ?? '');
            $otpExpiry = (string) ($_SESSION['pending_otp_expires_at'] ?? '');
            $success = 'A new OTP was sent to your email.';
        } else {
            $errors[] = (string) ($otpSend['message'] ?? 'Could not resend OTP. Try again later.');
        }
    } elseif ($action === 'cancel') {
        clear_pending_login();
        set_flash_success('Login request cancelled.');
        redirect('login.php');
    } else {
        $otp = trim((string) ($_POST['otp'] ?? ''));

        if (!preg_match('/^[0-9]{6}$/', $otp)) {
            $errors[] = 'Enter a valid 6-digit OTP.';
        } else {
            $verify = verify_login_otp((int) $_SESSION['pending_user_id'], $otp);

            if (!($verify['ok'] ?? false)) {
                $errors[] = (string) ($verify['message'] ?? 'OTP verification failed.');
            } else {
                $userStmt = db()->prepare('SELECT id, full_name FROM users WHERE id = ? LIMIT 1');
                $userStmt->bind_param('i', $_SESSION['pending_user_id']);
                $userStmt->execute();
                $user = $userStmt->get_result()->fetch_assoc();

                if (!$user) {
                    $errors[] = 'User not found. Please login again.';
                    clear_pending_login();
                } else {
                    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
                    $loginUpdate = db()->prepare('UPDATE users SET last_login_at = NOW(), last_login_ip = ? WHERE id = ?');
                    $loginUpdate->bind_param('si', $ip, $user['id']);
                    $loginUpdate->execute();

                    notify_user((int) $user['id'], 'security', 'New Login', 'Login successful from IP ' . $ip . ' at ' . date('Y-m-d H:i:s'));
                    $mailBody = "Hi {$user['full_name']},\n\nA new login was detected on your account.\nIP: {$ip}\nTime: " . date('Y-m-d H:i:s') . "\n\nIf this was not you, reset your password immediately.";
                    send_app_mail($pendingEmail, APP_NAME . ' Login Alert', $mailBody, (SMTP_FROM_EMAIL !== '' ? SMTP_FROM_EMAIL : SMTP_USERNAME));

                    clear_pending_login();
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = (int) $user['id'];
                    $_SESSION['user_name'] = (string) $user['full_name'];
                    $_SESSION['last_login_at'] = date('Y-m-d H:i:s');
                    redirect('dashboard.php');
                }
            }
        }
    }
}

$pageTitle = 'Verify OTP';
require __DIR__ . '/partials/header.php';
?>
<section class="panel" style="max-width: 520px; margin-inline: auto;">
    <h2>Email OTP Verification</h2>
    <p class="muted">Enter the 6-digit OTP sent to <?= e($maskedEmail) ?>.</p>
    <?php if ($otpExpiry !== ''): ?>
        <p class="muted">OTP expires in <strong id="otpTimer" data-expiry="<?= e($otpExpiry) ?>">--:--</strong></p>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="flash success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <div class="flash error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <form method="post" autocomplete="off">
        <input type="hidden" name="action" value="verify">
        <div>
            <label for="otp">OTP Code</label>
            <input id="otp" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="Enter 6-digit code" required>
        </div>
        <button class="btn" type="submit">Verify and Login</button>
    </form>

    <div class="actions" style="margin-top: 12px;">
        <form method="post" style="display:inline;">
            <input type="hidden" name="action" value="resend">
            <button class="btn alt" type="submit">Resend OTP</button>
        </form>
        <form method="post" style="display:inline;">
            <input type="hidden" name="action" value="cancel">
            <button class="btn alt" type="submit">Cancel</button>
        </form>
    </div>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
