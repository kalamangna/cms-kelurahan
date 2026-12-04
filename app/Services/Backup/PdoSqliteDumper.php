<?php

namespace App\Services\Backup;

use PDO;
use RuntimeException;
use Spatie\DbDumper\Databases\Sqlite;

class PdoSqliteDumper extends Sqlite
{
    /**
     * Ekspor seluruh skema dan data SQLite ke berkas SQL tanpa proc_open.
     */
    public function dumpToFile(string $dumpFile): void
    {
        $pdo = new PDO('sqlite:'.$this->dbName, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        $handle = fopen($dumpFile, 'wb');
        if ($handle === false) {
            throw new RuntimeException("Tidak dapat membuka berkas backup: {$dumpFile}");
        }

        try {
            fwrite($handle, "PRAGMA foreign_keys=OFF;\n");
            fwrite($handle, "BEGIN TRANSACTION;\n\n");

            $tables = $this->resolveTables($pdo);

            foreach ($tables as $table) {
                $this->dumpTable($pdo, $handle, $table);
            }

            $this->dumpOtherObjects($pdo, $handle, $tables);

            fwrite($handle, "COMMIT;\n");
        } finally {
            fclose($handle);
        }
    }

    /**
     * @return array<int, string>
     */
    protected function resolveTables(PDO $pdo): array
    {
        $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
        if ($stmt === false) {
            return [];
        }

        $tables = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $name = (string) ($row['name'] ?? '');
            if ($name === '') {
                continue;
            }

            if (! empty($this->includeTables)) {
                if (in_array($name, $this->includeTables, true)) {
                    $tables[] = $name;
                }
            } elseif (! in_array($name, $this->excludeTables, true)) {
                $tables[] = $name;
            }
        }

        return $tables;
    }

    /**
     * @param  resource  $handle
     */
    protected function dumpTable(PDO $pdo, mixed $handle, string $table): void
    {
        $stmt = $pdo->prepare("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?");
        $stmt->execute([$table]);
        $sql = $stmt->fetchColumn();

        if (is_string($sql) && $sql !== '') {
            $quotedTable = $this->quoteIdentifier($table);
            fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n");
            fwrite($handle, $sql.";\n");
        }

        if (! $this->includeData) {
            fwrite($handle, "\n");

            return;
        }

        $quotedTable = $this->quoteIdentifier($table);
        $dataStmt = $pdo->query("SELECT * FROM {$quotedTable}");
        if ($dataStmt === false) {
            return;
        }

        while ($row = $dataStmt->fetch(PDO::FETCH_ASSOC)) {
            $columns = implode(', ', array_map(fn (string $col): string => $this->quoteIdentifier($col), array_keys($row)));
            $values = implode(', ', array_map(fn (mixed $val): string => $this->formatSqlValue($pdo, $val), array_values($row)));
            fwrite($handle, "INSERT INTO {$quotedTable} ({$columns}) VALUES ({$values});\n");
        }

        fwrite($handle, "\n");
    }

    /**
     * @param  resource  $handle
     * @param  array<int, string>  $includedTables
     */
    protected function dumpOtherObjects(PDO $pdo, mixed $handle, array $includedTables): void
    {
        $stmt = $pdo->query("SELECT type, tbl_name, sql FROM sqlite_master WHERE type IN ('index', 'trigger', 'view') AND sql IS NOT NULL");
        if ($stmt === false) {
            return;
        }

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $type = (string) ($row['type'] ?? '');
            $tableName = (string) ($row['tbl_name'] ?? '');
            $sql = (string) ($row['sql'] ?? '');

            if ($sql === '') {
                continue;
            }

            if ($type !== 'view' && ! in_array($tableName, $includedTables, true)) {
                continue;
            }

            fwrite($handle, $sql.";\n");
        }
    }

    protected function quoteIdentifier(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }

    protected function formatSqlValue(PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        return $pdo->quote((string) $value);
    }
}
