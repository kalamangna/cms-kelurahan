<?php

namespace App\Services\Backup;

use PDO;
use RuntimeException;
use Spatie\DbDumper\Databases\MySql;

class PdoMySqlDumper extends MySql
{
    /**
     * Ekspor seluruh skema dan data MySQL/MariaDB ke berkas SQL tanpa proc_open.
     */
    public function dumpToFile(string $dumpFile): void
    {
        $pdo = $this->createPdoConnection();
        $handle = fopen($dumpFile, 'wb');

        if ($handle === false) {
            throw new RuntimeException("Tidak dapat membuka berkas backup: {$dumpFile}");
        }

        try {
            $charset = $this->defaultCharacterSet ?: 'utf8mb4';
            fwrite($handle, "-- Pure-PHP PDO MySQL Dump\n");
            fwrite($handle, "SET NAMES {$charset};\n");
            fwrite($handle, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            [$tables, $views] = $this->resolveTablesAndViews($pdo);

            foreach ($tables as $table) {
                $this->dumpTable($pdo, $handle, $table);
            }

            foreach ($views as $view) {
                $this->dumpView($pdo, $handle, $view);
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }
    }

    protected function createPdoConnection(): PDO
    {
        $charset = $this->defaultCharacterSet ?: 'utf8mb4';
        $dsn = $this->socket !== ''
            ? "mysql:unix_socket={$this->socket};dbname={$this->dbName};charset={$charset}"
            : "mysql:host={$this->host};port={$this->port};dbname={$this->dbName};charset={$charset}";

        return new PDO($dsn, $this->userName, $this->password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, string>}
     */
    protected function resolveTablesAndViews(PDO $pdo): array
    {
        $tables = [];
        $views = [];

        $stmt = $pdo->query('SHOW FULL TABLES');
        if ($stmt === false) {
            return [[], []];
        }

        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $name = (string) ($row[0] ?? '');
            $type = strtoupper((string) ($row[1] ?? 'BASE TABLE'));

            if ($name === '' || ! $this->shouldIncludeTable($name)) {
                continue;
            }

            if ($type === 'VIEW') {
                $views[] = $name;
            } else {
                $tables[] = $name;
            }
        }

        return [$tables, $views];
    }

    protected function shouldIncludeTable(string $table): bool
    {
        if (! empty($this->includeTables)) {
            return in_array($table, $this->includeTables, true);
        }

        return ! in_array($table, $this->excludeTables, true);
    }

    /**
     * @param  resource  $handle
     */
    protected function dumpTable(PDO $pdo, mixed $handle, string $table): void
    {
        $quotedTable = $this->quoteIdentifier($table);
        fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n");

        $createStmt = $pdo->query("SHOW CREATE TABLE {$quotedTable}");
        $createRow = $createStmt ? $createStmt->fetch(PDO::FETCH_NUM) : false;

        if ($createRow && isset($createRow[1])) {
            fwrite($handle, $createRow[1].";\n\n");
        }

        if (! $this->includeData || in_array($table, $this->excludeTablesData, true)) {
            return;
        }

        $dataStmt = $pdo->query("SELECT * FROM {$quotedTable}");
        if ($dataStmt === false) {
            return;
        }

        $columnList = null;
        $batch = [];
        $batchSize = 100;

        while ($row = $dataStmt->fetch(PDO::FETCH_ASSOC)) {
            if ($columnList === null) {
                $columns = array_map(fn (string $col): string => $this->quoteIdentifier($col), array_keys($row));
                $columnList = implode(', ', $columns);
            }

            $values = array_map(fn (mixed $val): string => $this->formatSqlValue($pdo, $val), array_values($row));
            $batch[] = '('.implode(', ', $values).')';

            if (count($batch) >= $batchSize) {
                fwrite($handle, "INSERT INTO {$quotedTable} ({$columnList}) VALUES\n".implode(",\n", $batch).";\n");
                $batch = [];
            }
        }

        if (! empty($batch) && $columnList !== null) {
            fwrite($handle, "INSERT INTO {$quotedTable} ({$columnList}) VALUES\n".implode(",\n", $batch).";\n");
        }

        fwrite($handle, "\n");
    }

    /**
     * @param  resource  $handle
     */
    protected function dumpView(PDO $pdo, mixed $handle, string $view): void
    {
        $quotedView = $this->quoteIdentifier($view);
        fwrite($handle, "DROP VIEW IF EXISTS {$quotedView};\n");

        $createStmt = $pdo->query("SHOW CREATE VIEW {$quotedView}");
        $createRow = $createStmt ? $createStmt->fetch(PDO::FETCH_NUM) : false;

        if ($createRow && isset($createRow[1])) {
            fwrite($handle, $createRow[1].";\n\n");
        }
    }

    protected function quoteIdentifier(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }

    protected function formatSqlValue(PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $pdo->quote((string) $value);
    }
}
