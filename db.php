<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): mysqli
{
    static $conn = null;

    if ($conn instanceof mysqli) {
        return $conn;
    }

    if (!class_exists('mysqli')) {
        throw new RuntimeException(
            'MySQL extension is not enabled in PHP.'
        );
    }

    if (function_exists('mysqli_report')) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    }

    // 🔥 Use ENV or fallback to constants
    $host = getenv('BANK_DB_HOST') ?: DB_HOST;
    $user = getenv('BANK_DB_USER') ?: DB_USER;
    $pass = getenv('BANK_DB_PASS') ?: DB_PASS;
    $name = getenv('BANK_DB_NAME') ?: DB_NAME;
    $port = getenv('BANK_DB_PORT') ?: 3306;

    $conn = new mysqli($host, $user, $pass, $name, (int)$port);
    $conn->set_charset('utf8mb4');

    return $conn;
}