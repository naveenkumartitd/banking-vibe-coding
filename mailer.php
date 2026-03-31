<?php
declare(strict_types=1);

function set_email_last_error(string $message): void
{
    $GLOBALS['EMAIL_LAST_ERROR'] = $message;
}

function get_email_last_error(): string
{
    return (string) ($GLOBALS['EMAIL_LAST_ERROR'] ?? 'Email delivery failed.');
}

function sendEmail(string $to, string $subject, string $html): bool
{
    $autoloadPath = __DIR__ . '/vendor/autoload.php';
    if (!is_file($autoloadPath)) {
        set_email_last_error('Mailer dependency missing. Run composer install.');
        error_log('Mail send failed: vendor/autoload.php not found.');
        return false;
    }

    require_once $autoloadPath;

    $to = trim($to);
    $subject = trim($subject);
    $html = trim($html);

    $host = getenv('BANK_SMTP_HOST') ?: (defined('SMTP_HOST') ? SMTP_HOST : 'smtp-relay.brevo.com');
    $port = (int) (getenv('BANK_SMTP_PORT') ?: (defined('SMTP_PORT') ? SMTP_PORT : 587));
    $user = getenv('BANK_SMTP_USER') ?: (defined('SMTP_USERNAME') ? SMTP_USERNAME : '');
    $pass = getenv('BANK_SMTP_PASS') ?: (defined('SMTP_PASSWORD') ? SMTP_PASSWORD : '');
    $fromEmail = getenv('BANK_SMTP_FROM_EMAIL') ?: (defined('SMTP_FROM_EMAIL') ? SMTP_FROM_EMAIL : '');
    $fromName = getenv('BANK_SMTP_FROM_NAME') ?: (defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'Mariamman Indian Bank');

    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        set_email_last_error('Invalid recipient email address.');
        return false;
    }

    if ($subject === '') {
        set_email_last_error('Email subject is required.');
        return false;
    }

    if ($html === '') {
        set_email_last_error('Email body is required.');
        return false;
    }

    if ($host === '' || $port <= 0 || $user === '' || $pass === '' || $fromEmail === '') {
        set_email_last_error('SMTP is not configured. Set BANK_SMTP_HOST, BANK_SMTP_PORT, BANK_SMTP_USER, BANK_SMTP_PASS, BANK_SMTP_FROM_EMAIL.');
        return false;
    }

    if (!filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
        set_email_last_error('Sender email is invalid. Check BANK_SMTP_FROM_EMAIL.');
        return false;
    }

    try {
        $mailer = new PHPMailer\PHPMailer\PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = getenv('BANK_SMTP_HOST') ?: $host;
        $mailer->SMTPAuth = true;
        $mailer->Username = getenv('BANK_SMTP_USER') ?: $user;
        $mailer->Password = getenv('BANK_SMTP_PASS') ?: $pass;
        $mailer->SMTPDebug = 2;
        $mailer->SMTPSecure = 'tls';
        $mailer->Port = (int) (getenv('BANK_SMTP_PORT') ?: 587);
        $mailer->CharSet = 'UTF-8';
        $mailer->setFrom($fromEmail, $fromName);
        $mailer->addAddress($to);
        $mailer->Subject = $subject;
        $mailer->isHTML(true);
        $mailer->Body = $html;
        $mailer->AltBody = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $html)));

        $mailer->send();
        set_email_last_error('');
        return true;
    } catch (Throwable $e) {
        error_log('SMTP send failed: ' . $e->getMessage());
        set_email_last_error('Unable to deliver email at the moment.');
        return false;
    }
}

function email_template_layout(string $title, string $intro, string $contentHtml): string
{
    $titleEsc = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    $introEsc = htmlspecialchars($intro, ENT_QUOTES, 'UTF-8');

    return '<!doctype html>'
        . '<html><body style="margin:0;padding:0;background:#f4f7fb;font-family:Arial,sans-serif;color:#1f2937;">'
        . '<div style="max-width:620px;margin:24px auto;padding:0 12px;">'
        . '<div style="background:#0b3a6e;color:#ffffff;padding:18px 22px;border-radius:12px 12px 0 0;">'
        . '<div style="font-size:20px;font-weight:700;">Mariamman Indian Bank</div>'
        . '<div style="font-size:12px;opacity:0.9;margin-top:4px;">Secure Transactional Notification</div>'
        . '</div>'
        . '<div style="background:#ffffff;padding:22px;border:1px solid #dbe4f0;border-top:0;border-radius:0 0 12px 12px;">'
        . '<h2 style="margin:0 0 12px 0;font-size:20px;color:#0f172a;">' . $titleEsc . '</h2>'
        . '<p style="margin:0 0 18px 0;font-size:14px;line-height:1.6;color:#334155;">' . $introEsc . '</p>'
        . $contentHtml
        . '<hr style="border:none;border-top:1px solid #e2e8f0;margin:20px 0;">'
        . '<p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;">'
        . 'Security notice: If you didn\'t request this, ignore this email.'
        . '</p>'
        . '</div>'
        . '</div>'
        . '</body></html>';
}

function registration_username_email_html(string $fullName, string $username): string
{
    $nameEsc = htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8');
    $usernameEsc = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');

    $content = '<p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">Dear ' . $nameEsc . ',</p>'
        . '<p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">Your account has been created successfully. Use this username to sign in:</p>'
        . '<div style="margin:14px 0;padding:14px;border-radius:10px;background:#eff6ff;border:1px solid #bfdbfe;text-align:center;">'
        . '<span style="font-size:22px;letter-spacing:1px;font-weight:700;color:#0b3a6e;">' . $usernameEsc . '</span>'
        . '</div>'
        . '<p style="margin:0;font-size:14px;line-height:1.6;">You can log in using either your email address or this username.</p>';

    return email_template_layout('Welcome to Mariamman Indian Bank', 'Your new digital banking profile is ready.', $content);
}

function otp_verification_email_html(string $otp, int $expiryMinutes): string
{
    $otpEsc = htmlspecialchars($otp, ENT_QUOTES, 'UTF-8');

    $content = '<p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">Use the OTP below to verify your login:</p>'
        . '<div style="margin:14px 0;padding:14px;border-radius:10px;background:#f8fafc;border:1px solid #cbd5e1;text-align:center;">'
        . '<span style="font-size:28px;letter-spacing:6px;font-weight:700;color:#0b3a6e;"><strong>' . $otpEsc . '</strong></span>'
        . '</div>'
        . '<p style="margin:0;font-size:14px;line-height:1.6;">This OTP expires in <strong>' . $expiryMinutes . ' minutes</strong>.</p>';

    return email_template_layout('Login OTP Verification', 'A secure one-time password was generated for your account.', $content);
}

function transaction_alert_email_html(
    string $customerName,
    string $direction,
    float $amount,
    string $counterpartyAccount,
    string $createdAt,
    string $note
): string {
    $nameEsc = htmlspecialchars($customerName, ENT_QUOTES, 'UTF-8');
    $directionEsc = htmlspecialchars($direction, ENT_QUOTES, 'UTF-8');
    $counterpartyEsc = htmlspecialchars($counterpartyAccount, ENT_QUOTES, 'UTF-8');
    $timeEsc = htmlspecialchars($createdAt, ENT_QUOTES, 'UTF-8');
    $noteEsc = htmlspecialchars($note, ENT_QUOTES, 'UTF-8');

    $content = '<p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">Hello ' . $nameEsc . ',</p>'
        . '<p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">A transaction has been ' . $directionEsc . ' on your account.</p>'
        . '<table style="width:100%;border-collapse:collapse;font-size:14px;">'
        . '<tr><td style="padding:8px 0;color:#475569;">Amount</td><td style="padding:8px 0;text-align:right;font-weight:700;color:#0b3a6e;">Rs ' . number_format($amount, 2) . '</td></tr>'
        . '<tr><td style="padding:8px 0;color:#475569;">Counterparty</td><td style="padding:8px 0;text-align:right;">' . $counterpartyEsc . '</td></tr>'
        . '<tr><td style="padding:8px 0;color:#475569;">Time</td><td style="padding:8px 0;text-align:right;">' . $timeEsc . '</td></tr>'
        . '<tr><td style="padding:8px 0;color:#475569;">Note</td><td style="padding:8px 0;text-align:right;">' . $noteEsc . '</td></tr>'
        . '</table>';

    return email_template_layout('Transaction Alert', 'This is a confirmation for recent activity in your Mariamman Indian Bank account.', $content);
}

function login_alert_email_html(string $fullName, string $ip, string $at): string
{
    $nameEsc = htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8');
    $ipEsc = htmlspecialchars($ip, ENT_QUOTES, 'UTF-8');
    $atEsc = htmlspecialchars($at, ENT_QUOTES, 'UTF-8');

    $content = '<p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">Hi ' . $nameEsc . ',</p>'
        . '<p style="margin:0 0 12px 0;font-size:14px;line-height:1.6;">A new login to your account was detected:</p>'
        . '<ul style="margin:0 0 0 20px;padding:0;font-size:14px;line-height:1.8;">'
        . '<li>IP Address: ' . $ipEsc . '</li>'
        . '<li>Time: ' . $atEsc . '</li>'
        . '</ul>';

    return email_template_layout('Security Login Alert', 'We are informing you about important account access activity.', $content);
}
