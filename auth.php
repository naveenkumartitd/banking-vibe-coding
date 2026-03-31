<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/db.php';

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']) && is_int($_SESSION['user_id']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        $_SESSION['flash_error'] = 'Please login to continue.';
        redirect('login.php');
    }
}

function is_admin_logged_in(): bool
{
    return isset($_SESSION['admin_auth']) && $_SESSION['admin_auth'] === true;
}

function require_admin_login(): void
{
    if (!is_admin_logged_in()) {
        set_admin_flash_error('Please login as admin to continue.');
        redirect('admin.php');
    }
}

function admin_credentials_valid(string $username, string $password): bool
{
    return hash_equals(ADMIN_USERNAME, $username) && hash_equals(ADMIN_PASSWORD, $password);
}

function flash_error(): ?string
{
    if (!isset($_SESSION['flash_error'])) {
        return null;
    }

    $msg = (string) $_SESSION['flash_error'];
    unset($_SESSION['flash_error']);

    return $msg;
}

function flash_success(): ?string
{
    if (!isset($_SESSION['flash_success'])) {
        return null;
    }

    $msg = (string) $_SESSION['flash_success'];
    unset($_SESSION['flash_success']);

    return $msg;
}

function set_flash_error(string $msg): void
{
    $_SESSION['flash_error'] = $msg;
}

function set_flash_success(string $msg): void
{
    $_SESSION['flash_success'] = $msg;
}

function admin_flash_error(): ?string
{
    if (!isset($_SESSION['admin_flash_error'])) {
        return null;
    }

    $msg = (string) $_SESSION['admin_flash_error'];
    unset($_SESSION['admin_flash_error']);

    return $msg;
}

function admin_flash_success(): ?string
{
    if (!isset($_SESSION['admin_flash_success'])) {
        return null;
    }

    $msg = (string) $_SESSION['admin_flash_success'];
    unset($_SESSION['admin_flash_success']);

    return $msg;
}

function set_admin_flash_error(string $msg): void
{
    $_SESSION['admin_flash_error'] = $msg;
}

function set_admin_flash_success(string $msg): void
{
    $_SESSION['admin_flash_success'] = $msg;
}

function current_user(): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    $stmt = db()->prepare('SELECT id, full_name, email, phone, account_number, balance FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_assoc() ?: null;
}

function generate_account_number(mysqli $conn): string
{
    do {
        $candidate = 'NB' . str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
        $stmt = $conn->prepare('SELECT id FROM users WHERE account_number = ? LIMIT 1');
        $stmt->bind_param('s', $candidate);
        $stmt->execute();
        $exists = (bool) $stmt->get_result()->fetch_assoc();
    } while ($exists);

    return $candidate;
}

function generate_username(mysqli $conn, string $fullName): string
{
    $base = strtolower((string) preg_replace('/[^a-z0-9]+/i', '', $fullName));
    if ($base === '') {
        $base = 'user';
    }
    $base = substr($base, 0, 10);

    do {
        $candidate = $base . str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        $stmt = $conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
        $stmt->bind_param('s', $candidate);
        $stmt->execute();
        $exists = (bool) $stmt->get_result()->fetch_assoc();
    } while ($exists);

    return $candidate;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function set_pending_login(int $userId, string $userName, string $email): void
{
    $_SESSION['pending_user_id'] = $userId;
    $_SESSION['pending_user_name'] = $userName;
    $_SESSION['pending_user_email'] = $email;
}

function clear_pending_login(): void
{
    unset($_SESSION['pending_user_id'], $_SESSION['pending_user_name'], $_SESSION['pending_user_email'], $_SESSION['pending_otp_expires_at']);
}

function has_pending_login(): bool
{
    return isset($_SESSION['pending_user_id']) && is_int($_SESSION['pending_user_id'])
        && isset($_SESSION['pending_user_email']) && is_string($_SESSION['pending_user_email']);
}

function send_login_otp(int $userId, string $email): array
{
    $autoloadPath = __DIR__ . '/vendor/autoload.php';
    if (!file_exists($autoloadPath)) {
        return ['ok' => false, 'message' => 'Mailer dependency missing. Run composer install.'];
    }

    if (SMTP_USERNAME === '' || SMTP_PASSWORD === '') {
        return ['ok' => false, 'message' => 'SMTP is not configured. Set BANK_SMTP_USER and BANK_SMTP_PASS.'];
    }

    require_once $autoloadPath;

    $conn = db();
    $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $otpHash = password_hash($otp, PASSWORD_DEFAULT);
    $expiresAt = (new DateTimeImmutable('+' . OTP_EXPIRY_MINUTES . ' minutes'))->format('Y-m-d H:i:s');

    $subject = APP_NAME . ' Login OTP';
    $body = "Your One-Time Password (OTP) is: {$otp}\n\n"
        . 'It expires in ' . OTP_EXPIRY_MINUTES . " minutes.\n"
        . 'If you did not request this login, please ignore this message.';

    $fromEmail = SMTP_FROM_EMAIL !== '' ? SMTP_FROM_EMAIL : SMTP_USERNAME;
    if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => 'SMTP sender email is invalid. Check BANK_SMTP_FROM_EMAIL or BANK_SMTP_USER.'];
    }

    $mailSend = send_app_mail($email, $subject, $body, $fromEmail);
    if (!($mailSend['ok'] ?? false)) {
        return $mailSend;
    }

    $cleanup = $conn->prepare('DELETE FROM login_otps WHERE user_id = ?');
    $cleanup->bind_param('i', $userId);
    $cleanup->execute();

    $insert = $conn->prepare('INSERT INTO login_otps (user_id, otp_hash, expires_at) VALUES (?, ?, ?)');
    $insert->bind_param('iss', $userId, $otpHash, $expiresAt);
    $insert->execute();

    return ['ok' => true, 'message' => 'OTP sent successfully.', 'expiresAt' => $expiresAt];
}

function send_account_username_email(string $email, string $fullName, string $username): array
{
    if ($email === '') {
        return ['ok' => false, 'message' => 'Email is required to send account username.'];
    }

    $fromEmail = SMTP_FROM_EMAIL !== '' ? SMTP_FROM_EMAIL : SMTP_USERNAME;
    if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => 'SMTP sender email is invalid.'];
    }

    $subject = APP_NAME . ' Account Username';
    $body = "Dear {$fullName},\n\n"
        . "Your account has been created successfully.\n"
        . "Your username is: {$username}\n\n"
        . "You can login using either your email or this username.\n"
        . "Please keep it safe.\n\n"
        . "Regards,\n" . APP_NAME;

    return send_app_mail($email, $subject, $body, $fromEmail);
}

function send_app_mail(string $to, string $subject, string $body, string $fromEmail): array
{
    $autoloadPath = __DIR__ . '/vendor/autoload.php';
    if (!file_exists($autoloadPath)) {
        return ['ok' => false, 'message' => 'Mailer dependency missing. Run composer install.'];
    }

    if (SMTP_USERNAME === '' || SMTP_PASSWORD === '') {
        return ['ok' => false, 'message' => 'SMTP is not configured. Set BANK_SMTP_USER and BANK_SMTP_PASS.'];
    }

    require_once $autoloadPath;

    try {
        $mailer = new PHPMailer\PHPMailer\PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = SMTP_HOST;
        $mailer->Port = SMTP_PORT;
        $mailer->SMTPAuth = true;
        $mailer->Username = SMTP_USERNAME;
        $mailer->Password = SMTP_PASSWORD;

        if (SMTP_SECURE === 'ssl') {
            $mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mailer->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        }

        $mailer->CharSet = 'UTF-8';
        $mailer->setFrom($fromEmail, SMTP_FROM_NAME);
        $mailer->addAddress($to);
        $mailer->Subject = $subject;
        $mailer->Body = $body;
        $mailer->send();

        return ['ok' => true, 'message' => 'Mail sent successfully.'];
    } catch (Throwable $e) {
        error_log('SMTP send failed: ' . $e->getMessage());
        return ['ok' => false, 'message' => 'SMTP authentication or delivery failed. Verify SMTP settings and app password.'];
    }
}

function notify_user(int $userId, string $type, string $title, string $message): void
{
    $stmt = db()->prepare('INSERT INTO notifications (user_id, type, title, message) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('isss', $userId, $type, $title, $message);
    $stmt->execute();
}

function get_user_notifications(int $userId, int $limit = 8): array
{
    $limit = max(1, min($limit, 50));
    $stmt = db()->prepare('SELECT id, type, title, message, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?');
    $stmt->bind_param('ii', $userId, $limit);
    $stmt->execute();
    $result = $stmt->get_result();

    return $result->fetch_all(MYSQLI_ASSOC);
}

function transfer_funds(int $senderId, string $receiverAccount, float $amount, ?string $note = null): array
{
    $conn = db();

    try {
        $conn->begin_transaction();

        $senderStmt = $conn->prepare('SELECT id, balance, account_number, full_name FROM users WHERE id = ? FOR UPDATE');
        $senderStmt->bind_param('i', $senderId);
        $senderStmt->execute();
        $sender = $senderStmt->get_result()->fetch_assoc();

        if (!$sender) {
            $conn->rollback();
            return ['ok' => false, 'message' => 'Sender account not found.'];
        }

        $receiverStmt = $conn->prepare('SELECT id, account_number, full_name FROM users WHERE account_number = ? FOR UPDATE');
        $receiverStmt->bind_param('s', $receiverAccount);
        $receiverStmt->execute();
        $receiver = $receiverStmt->get_result()->fetch_assoc();

        if (!$receiver) {
            $conn->rollback();
            return ['ok' => false, 'message' => 'Receiver account not found.'];
        }

        if ((int) $receiver['id'] === (int) $sender['id']) {
            $conn->rollback();
            return ['ok' => false, 'message' => 'Cannot transfer to your own account.'];
        }

        if ((float) $sender['balance'] < $amount) {
            $conn->rollback();
            return ['ok' => false, 'message' => 'Insufficient balance for this transfer.'];
        }

        $debit = $conn->prepare('UPDATE users SET balance = balance - ? WHERE id = ?');
        $debit->bind_param('di', $amount, $sender['id']);
        $debit->execute();

        $credit = $conn->prepare('UPDATE users SET balance = balance + ? WHERE id = ?');
        $credit->bind_param('di', $amount, $receiver['id']);
        $credit->execute();

        $txNote = $note !== null && trim($note) !== '' ? trim($note) : null;
        $insert = $conn->prepare('INSERT INTO transactions (sender_id, receiver_id, amount, note, created_at) VALUES (?, ?, ?, ?, NOW())');
        $insert->bind_param('iids', $sender['id'], $receiver['id'], $amount, $txNote);
        $insert->execute();

        $conn->commit();

        notify_user((int) $sender['id'], 'transfer', 'Transfer Sent', 'Rs ' . number_format($amount, 2) . ' sent to ' . $receiver['account_number']);
        notify_user((int) $receiver['id'], 'transfer', 'Amount Received', 'Rs ' . number_format($amount, 2) . ' received from ' . $sender['account_number']);

        return ['ok' => true, 'message' => 'Transfer successful. Amount sent to ' . $receiver['account_number'] . '.'];
    } catch (Throwable $e) {
        $conn->rollback();
        return ['ok' => false, 'message' => 'Transfer failed due to a server error. Try again.'];
    }
}

function process_due_scheduled_transfers_for_user(int $userId): void
{
    $stmt = db()->prepare(
        "SELECT st.id, st.sender_id, st.amount, st.note, st.recurrence, st.next_run_at, u.account_number AS receiver_account
         FROM scheduled_transfers st
         INNER JOIN users u ON u.id = st.receiver_id
         WHERE st.sender_id = ? AND st.status = 'pending' AND st.next_run_at <= NOW()
         ORDER BY st.next_run_at ASC"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $rows = $stmt->get_result();

    while ($row = $rows->fetch_assoc()) {
        $run = transfer_funds((int) $row['sender_id'], (string) $row['receiver_account'], (float) $row['amount'], (string) ($row['note'] ?? ''));

        if (!($run['ok'] ?? false)) {
            $fail = db()->prepare("UPDATE scheduled_transfers SET status = 'failed', last_run_at = NOW() WHERE id = ?");
            $scheduleId = (int) $row['id'];
            $fail->bind_param('i', $scheduleId);
            $fail->execute();
            continue;
        }

        $recurrence = (string) $row['recurrence'];
        $scheduleId = (int) $row['id'];

        if ($recurrence === 'none') {
            $done = db()->prepare("UPDATE scheduled_transfers SET status = 'completed', last_run_at = NOW() WHERE id = ?");
            $done->bind_param('i', $scheduleId);
            $done->execute();
            continue;
        }

        $nextRunExpr = match ($recurrence) {
            'daily' => 'DATE_ADD(next_run_at, INTERVAL 1 DAY)',
            'weekly' => 'DATE_ADD(next_run_at, INTERVAL 1 WEEK)',
            'monthly' => 'DATE_ADD(next_run_at, INTERVAL 1 MONTH)',
            default => 'DATE_ADD(next_run_at, INTERVAL 1 DAY)',
        };

        $recurring = db()->prepare("UPDATE scheduled_transfers SET last_run_at = NOW(), next_run_at = {$nextRunExpr} WHERE id = ?");
        $recurring->bind_param('i', $scheduleId);
        $recurring->execute();
    }
}

function is_user_locked(array $user): bool
{
    if (!isset($user['locked_until']) || $user['locked_until'] === null || (string) $user['locked_until'] === '') {
        return false;
    }

    return strtotime((string) $user['locked_until']) > time();
}

function remaining_lock_minutes(array $user): int
{
    if (!is_user_locked($user)) {
        return 0;
    }

    $remaining = (int) ceil((strtotime((string) $user['locked_until']) - time()) / 60);
    return max(1, $remaining);
}

function verify_login_otp(int $userId, string $otp): array
{
    $stmt = db()->prepare(
        'SELECT id, otp_hash, attempts, expires_at, used_at
         FROM login_otps
         WHERE user_id = ?
         ORDER BY id DESC
         LIMIT 1'
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row) {
        return ['ok' => false, 'message' => 'OTP not found. Please request a new OTP.'];
    }

    if ($row['used_at'] !== null) {
        return ['ok' => false, 'message' => 'This OTP was already used.'];
    }

    if ((int) $row['attempts'] >= OTP_MAX_ATTEMPTS) {
        return ['ok' => false, 'message' => 'Too many attempts. Please request a new OTP.'];
    }

    if (strtotime((string) $row['expires_at']) < time()) {
        return ['ok' => false, 'message' => 'OTP expired. Please request a new OTP.'];
    }

    if (!password_verify($otp, (string) $row['otp_hash'])) {
        $update = db()->prepare('UPDATE login_otps SET attempts = attempts + 1 WHERE id = ?');
        $otpId = (int) $row['id'];
        $update->bind_param('i', $otpId);
        $update->execute();

        return ['ok' => false, 'message' => 'Invalid OTP code.'];
    }

    $mark = db()->prepare('UPDATE login_otps SET used_at = NOW() WHERE id = ?');
    $otpId = (int) $row['id'];
    $mark->bind_param('i', $otpId);
    $mark->execute();

    return ['ok' => true, 'message' => 'OTP verified successfully.'];
}
