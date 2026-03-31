<?php
declare(strict_types=1);

// CLI-only access keeps this migration endpoint private in production web traffic.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit('Not Found');
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/migrations/MigrationRunner.php';

$plan = require __DIR__ . '/migrations/column_migrations.php';

echo "== Database Migration ==\n";

try {
    $runner = new MigrationRunner(db());
    $result = $runner->run($plan);

    foreach ($result['executed'] as $line) {
        echo "[OK] {$line}\n";
    }

    foreach ($result['skipped'] as $line) {
        echo "[SKIP] {$line}\n";
    }

    foreach ($result['errors'] as $line) {
        fwrite(STDERR, "[ERROR] {$line}\n");
    }

    if (!$result['ok']) {
        fwrite(STDERR, "Migration completed with errors.\n");
        exit(1);
    }

    echo "Migration completed successfully.\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, '[FATAL] ' . $e->getMessage() . "\n");
    exit(1);
}
