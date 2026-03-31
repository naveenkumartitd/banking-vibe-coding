# Mariamman Indian Bank Web Application

A modern banking web application built with PHP, MySQL, HTML, CSS, and JavaScript.

## Overview

This website provides an end-to-end digital banking flow:

1. User registration with auto-generated account number.
2. Login using password + OTP verification through email.
3. Secure session-based access to dashboard and transactions.
4. Amount transfer between bank users.
5. Statement and admin monitoring pages.
6. Responsive premium UI with glassmorphism cards, live balance updates, and dark mode.

## Core Features

- User registration and authentication.
- OTP-based login verification using PHPMailer with Brevo SMTP.
- Auto-generated account number format: NB + 8 random digits.
- Account number masking on dashboard for privacy.
- Transaction processing with balance checks and database transactions.
- Login using email or username.
- Auto-generated username on account creation and email notification.
- Recent transactions and statement history.
- User profile edit page (name, phone, DOB).
- Admin dashboard for all users and all transactions.
- Admin add/delete customer account support.
- Live balance polling (AJAX endpoint).
- Responsive fintech-style dashboard (desktop + mobile).
- Mobile bottom navigation and touch-friendly cards.

## Technology Stack

- Backend: PHP 8+
- Database: MySQL 8+
- Mail: PHPMailer via Brevo SMTP
- Frontend: HTML5, CSS3, Vanilla JavaScript

## Project Structure

- `index.php` - Landing page
- `register.php` - User registration
- `login.php` - Login step 1 (email + password)
- `otp_verify.php` - Login step 2 (OTP verification)
- `dashboard.php` - User dashboard
- `profile.php` - User profile edit page
- `transfer.php` - Amount transfer page
- `statement.php` - User transaction statement
- `logout.php` - User logout
- `admin.php` - Admin login and monitoring dashboard
- `admin_logout.php` - Admin logout
- `balance_api.php` - AJAX endpoint for live balance and transaction count
- `auth.php` - Session/auth helpers, OTP helpers, account number generation
- `db.php` - Database connection bootstrap
- `config.php` - App constants and environment configuration
- `assets/style.css` - Shared UI styles
- `assets/app.js` - Shared frontend behavior
- `sql/schema.sql` - Database schema

## User Flow

1. Open home page.
2. Register account.
3. Login with email and password.
4. Enter OTP received by email.
5. Access dashboard.
6. Transfer money / view statement.
7. Logout.

## Admin Flow

1. Open admin page.
2. Login as admin.
3. View all users and all transactions.
4. Logout admin session.

## Setup Guide

### 1. Prerequisites

- PHP 8.x
- MySQL server
- Composer
- PHP extensions: `mysqli`, `mbstring`, `openssl`

### 2. Install Dependencies

```bash
composer install
```

### 3. Configure Database

Update database values in `config.php`:

- `DB_HOST`
- `DB_NAME`
- `DB_USER`
- `DB_PASS`

Import schema:

```bash
mysql -u root -p < sql/schema.sql
```

Run dynamic migrations (safe to run multiple times):

```bash
php migrate.php
```

### 4. Configure Brevo SMTP for Transactional Emails

Create a local env file:

```bash
cp .env.example .env
```

Update `.env` with SMTP values:

- `BREVO_API_KEY`
- `BANK_SMTP_HOST`
- `BANK_SMTP_PORT`
- `BANK_SMTP_USER`
- `BANK_SMTP_PASS`
- `BANK_SMTP_FROM_EMAIL`
- `BANK_SMTP_FROM_NAME`

Example:

```env
BREVO_API_KEY=your_brevo_api_key
BANK_SMTP_HOST=smtp-relay.brevo.com
BANK_SMTP_PORT=587
BANK_SMTP_USER=your_brevo_smtp_login
BANK_SMTP_PASS=your_brevo_smtp_key
BANK_SMTP_FROM_EMAIL=no-reply@yourdomain.com
BANK_SMTP_FROM_NAME=Mariamman Indian Bank
```

Use a verified sender domain/address in production.

### 5. Run Application

```bash
php -S localhost:8000
```

Open: http://localhost:8000

## Database Schema Summary

Schema file: `sql/schema.sql`

- `users`: customer profile, username, dob, login hash, account number, balance.
- `transactions`: sender/receiver transfer records.
- `login_otps`: OTP hashes, expiry, attempt tracking.

## API Endpoint

- `GET /balance_api.php`
	- Auth required.
	- Returns JSON with latest balance and transaction count.
	- Used for live dashboard updates.

## Security Notes

- Passwords are stored using PHP password hashing.
- OTP values are stored as hashes (not plain text).
- OTP includes expiry and maximum attempt checks.
- Sessions protect authenticated pages.
- Account numbers are masked in the user dashboard UI.

## UI/UX Notes

- Glassmorphism top navbar and card layout.
- Gradient-highlighted balance card.
- Card hover animations and soft shadows.
- Dark mode toggle persisted in local storage.
- Mobile-first behavior:
	- stacked sections
	- hamburger menu in top navbar
	- bottom navigation on dashboard

## Default Credentials

### Admin

- Username: `admin`
- Password: `admin123`

Override via env vars:

- `BANK_ADMIN_USER`
- `BANK_ADMIN_PASS`

## Troubleshooting

### MySQL extension not enabled

Error example:

- Call to undefined function mysqli_report()

Fix:

```bash
sudo apt update
sudo apt install php8.3-mysql
```

Restart PHP server afterward.

### Unknown database bank_app

Import the schema file:

```bash
mysql -u root -p < sql/schema.sql
```

### Existing database missing username or dob columns

Run:

```bash
php migrate.php
```

The migration runner checks columns with `SHOW COLUMNS` and adds only missing columns with `ALTER TABLE`.

### OTP email not sending

Check:

- Composer dependencies installed
- SMTP values are set in `.env`
- Sender domain/email is verified in Brevo
- `openssl` extension is enabled in PHP for TLS

### SMTP not configured message

Ensure these keys are set in `.env`:

- `BANK_SMTP_HOST`
- `BANK_SMTP_PORT`
- `BANK_SMTP_USER`
- `BANK_SMTP_PASS`
- `BANK_SMTP_FROM_EMAIL`

## Future Improvements

- Bill payment backend integration for the Pay Bills action.
- Export statement to PDF.
- Real chart library integration for analytics.
- Role-based admin model in database.

## Hosting Guide

### Option 1: Render (Recommended)

1. Push this project to GitHub.
2. In Render, create a new **Web Service** from your GitHub repo.
3. Choose **Docker** environment (uses provided `Dockerfile`).
4. Add environment variables in Render:
	- `BANK_APP_NAME`
	- `BANK_DB_HOST`
	- `BANK_DB_NAME`
	- `BANK_DB_USER`
	- `BANK_DB_PASS`
	- `BANK_ADMIN_USER`
	- `BANK_ADMIN_PASS`
	- `BREVO_API_KEY`
	- `BANK_SMTP_HOST`
	- `BANK_SMTP_PORT`
	- `BANK_SMTP_USER`
	- `BANK_SMTP_PASS`
	- `BANK_SMTP_FROM_EMAIL`
	- `BANK_SMTP_FROM_NAME`
5. Create a MySQL database service (Render/MySQL provider like Aiven/Railway/PlanetScale).
6. Run schema import once using your DB client:
	- `sql/schema.sql`
7. Deploy and open your Render URL.

### Option 2: cPanel/Shared Hosting

1. Upload project files to `public_html`.
2. Create MySQL DB + user in cPanel.
3. Import `sql/schema.sql` from phpMyAdmin.
4. Create `.env` in project root using `.env.example` values.
5. Set DB + SMTP values correctly.
6. Open your domain.

### Required Env Variables

Use `.env.example` as template.

Minimum for app startup:
- `BANK_DB_HOST`
- `BANK_DB_NAME`
- `BANK_DB_USER`
- `BANK_DB_PASS`

Minimum for OTP email:
- `BANK_SMTP_USER`
- `BANK_SMTP_PASS`

### Post-Deploy Checklist

1. Register a new test user.
2. Verify OTP email delivery.
3. Test login + dashboard load.
4. Test instant transfer and statement.
5. Test admin login and user management.
# banking-vibe-coding
