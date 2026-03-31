<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): mysqli
{
    static $conn = null;

    if (!class_exists('mysqli')) {
        throw new RuntimeException(
            'MySQL extension is not enabled in PHP. Install php8.3-mysql (or your PHP version mysql package) and restart the PHP server.'
        );
    }

    if ($conn instanceof mysqli) {
        return $conn;
    }

    if (function_exists('mysqli_report')) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    }

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset('utf8mb4');

    return $conn;
}
