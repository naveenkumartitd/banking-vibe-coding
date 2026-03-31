<?php
declare(strict_types=1);

final class MigrationRunner
{
    private mysqli $db;

    public function __construct(mysqli $db)
    {
        $this->db = $db;
    }

    /**
     * @param array<string, array<int, array{name:string, definition:string}>> $plan
     */
    public function run(array $plan): array
    {
        $results = [
            'ok' => true,
            'executed' => [],
            'skipped' => [],
            'errors' => [],
        ];

        foreach ($plan as $table => $columns) {
            if (!$this->isValidIdentifier($table)) {
                $results['ok'] = false;
                $results['errors'][] = "Invalid table identifier: {$table}";
                continue;
            }

            if (!$this->tableExists($table)) {
                $results['ok'] = false;
                $results['errors'][] = "Table not found: {$table}";
                continue;
            }

            foreach ($columns as $columnDef) {
                $column = (string) ($columnDef['name'] ?? '');
                $definition = trim((string) ($columnDef['definition'] ?? ''));

                if (!$this->isValidIdentifier($column)) {
                    $results['ok'] = false;
                    $results['errors'][] = "Invalid column identifier: {$table}.{$column}";
                    continue;
                }

                if ($definition === '') {
                    $results['ok'] = false;
                    $results['errors'][] = "Missing SQL definition for {$table}.{$column}";
                    continue;
                }

                try {
                    if ($this->columnExists($table, $column)) {
                        $results['skipped'][] = "{$table}.{$column} already exists";
                        continue;
                    }

                    $sql = sprintf(
                        'ALTER TABLE %s ADD COLUMN %s %s',
                        $this->quoteIdentifier($table),
                        $this->quoteIdentifier($column),
                        $definition
                    );

                    $this->db->query($sql);
                    $results['executed'][] = "Added {$table}.{$column}";
                } catch (Throwable $e) {
                    $results['ok'] = false;
                    $results['errors'][] = "Failed {$table}.{$column}: " . $e->getMessage();
                }
            }
        }

        return $results;
    }

    private function tableExists(string $table): bool
    {
        $sql = 'SHOW TABLES LIKE \'' . $this->db->real_escape_string($table) . '\'';
        $result = $this->db->query($sql);

        if (!$result instanceof mysqli_result) {
            return false;
        }

        $exists = $result->num_rows > 0;
        $result->free();

        return $exists;
    }

    private function columnExists(string $table, string $column): bool
    {
        $sql = sprintf(
            'SHOW COLUMNS FROM %s LIKE \'%s\'',
            $this->quoteIdentifier($table),
            $this->db->real_escape_string($column)
        );

        $result = $this->db->query($sql);

        if (!$result instanceof mysqli_result) {
            return false;
        }

        $exists = $result->num_rows > 0;
        $result->free();

        return $exists;
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    private function isValidIdentifier(string $identifier): bool
    {
        return (bool) preg_match('/^[A-Za-z0-9_]+$/', $identifier);
    }
}
