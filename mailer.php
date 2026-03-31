<?php
declare(strict_types=1);

function sendEmail(string $to, string $subject, string $html): array
{
    $to = trim($to);
    $subject = trim($subject);

    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => 'Invalid recipient email address.'];
    }

    if ($subject === '') {
        return ['ok' => false, 'message' => 'Email subject is required.'];
    }

    if (trim($html) === '') {
        return ['ok' => false, 'message' => 'Email body is required.'];
    }

    if (RESEND_API_KEY === '') {
        return ['ok' => false, 'message' => 'Resend API key is missing. Set RESEND_API_KEY in environment.'];
    }

    if (!filter_var(RESEND_FROM_EMAIL, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => 'Resend sender email is invalid. Set RESEND_FROM_EMAIL.'];
    }

    $payload = [
        'from' => RESEND_FROM_NAME . ' <' . RESEND_FROM_EMAIL . '>',
        'to' => [$to],
        'subject' => $subject,
        'html' => $html,
    ];

    if (!function_exists('curl_init')) {
        return ['ok' => false, 'message' => 'cURL extension is required for Resend API calls.'];
    }

    $ch = curl_init('https://api.resend.com/emails');
    if ($ch === false) {
        return ['ok' => false, 'message' => 'Could not initialize HTTP client for email delivery.'];
    }

    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . RESEND_API_KEY,
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_SLASHES),
    ]);

    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($response === false) {
        error_log('Resend request failed: ' . $curlError);
        return ['ok' => false, 'message' => 'Email provider request failed. Please try again later.'];
    }

    $data = json_decode((string) $response, true);

    if ($statusCode >= 200 && $statusCode < 300 && is_array($data) && isset($data['id'])) {
        return ['ok' => true, 'message' => 'Email sent successfully.', 'id' => (string) $data['id']];
    }

    $errorMessage = 'Email delivery failed.';
    if (is_array($data) && isset($data['message']) && is_string($data['message'])) {
        $errorMessage = $data['message'];
    }

    error_log('Resend API error (' . $statusCode . '): ' . $errorMessage);

    return ['ok' => false, 'message' => $errorMessage];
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
        . 'Security notice: If you did not request this action, please ignore this message and contact Mariamman Indian Bank support immediately.'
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
        . '<span style="font-size:28px;letter-spacing:6px;font-weight:700;color:#0b3a6e;">' . $otpEsc . '</span>'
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
