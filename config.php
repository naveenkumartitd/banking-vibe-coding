<?php
declare(strict_types=1);

$envPath = __DIR__ . '/.env';
if (is_file($envPath)) {
	$lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
	if (is_array($lines)) {
		foreach ($lines as $line) {
			$trimmed = trim($line);
			if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
				continue;
			}

			[$key, $value] = explode('=', $trimmed, 2);
			$key = trim($key);
			$value = trim($value);
			$value = trim($value, "\"'");

			if ($key !== '' && getenv($key) === false) {
				putenv($key . '=' . $value);
				$_ENV[$key] = $value;
				$_SERVER[$key] = $value;
			}
		}
	}
}

// Update these values for your local MySQL setup.
define('DB_HOST', getenv('BANK_DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('BANK_DB_NAME') ?: 'bank_app');
define('DB_USER', getenv('BANK_DB_USER') ?: 'root');
define('DB_PASS', getenv('BANK_DB_PASS') ?: 'Root@123');

define('APP_NAME', getenv('BANK_APP_NAME') ?: 'Mariamman Indian Bank');
// Admin login for admin.php (use env vars in production).
define('ADMIN_USERNAME', getenv('BANK_ADMIN_USER') ?: 'admin');
define('ADMIN_PASSWORD', getenv('BANK_ADMIN_PASS') ?: 'admin123');

// OTP configuration for email-based login verification.
define('OTP_EXPIRY_MINUTES', 10);
define('OTP_MAX_ATTEMPTS', 5);

// Brevo API configuration (used by mailer.php).
define('BREVO_API_KEY', getenv('BREVO_API_KEY') ?: '');

// SMTP configuration for PHPMailer (Brevo SMTP relay).
define('SMTP_HOST', getenv('BANK_SMTP_HOST') ?: 'smtp-relay.brevo.com');
define('SMTP_PORT', (int) (getenv('BANK_SMTP_PORT') ?: 587));
define('SMTP_USERNAME', getenv('BANK_SMTP_USER') ?: '');
define('SMTP_PASSWORD', getenv('BANK_SMTP_PASS') ?: '');
define('SMTP_FROM_EMAIL', getenv('BANK_SMTP_FROM_EMAIL') ?: '');
define('SMTP_FROM_NAME', getenv('BANK_SMTP_FROM_NAME') ?: 'Mariamman Indian Bank');
