<?php

namespace Tests\Feature;

use App\Services\Backup\PdoMySqlDumper;
use App\Services\Backup\PdoSqliteDumper;
use PDO;
use Spatie\Backup\Tasks\Backup\DbDumperFactory;
use Tests\TestCase;

class PdoBackupDumperTest extends TestCase
{
    public function test_pdo_sqlite_dumper_exports_and_restores_database_without_proc_open(): void
    {
        $sourceDb = tempnam(sys_get_temp_dir(), 'src_sqlite_');
        $dumpFile = tempnam(sys_get_temp_dir(), 'dump_sqlite_').'.sql';
        $restoredDb = tempnam(sys_get_temp_dir(), 'dst_sqlite_');

        try {
            $pdo = new PDO('sqlite:'.$sourceDb, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $pdo->exec('CREATE TABLE villages (id INTEGER PRIMARY KEY, name TEXT NOT NULL, note TEXT)');
            $pdo->exec('CREATE TABLE audit_logs (id INTEGER PRIMARY KEY, event TEXT)');
            $stmt = $pdo->prepare('INSERT INTO villages (id, name, note) VALUES (?, ?, ?)');
            $stmt->execute([1, "Desa Alenangka's", null]);
            $stmt->execute([2, 'Desa Contoh', 'Catatan resmi']);
            $pdo->exec("INSERT INTO audit_logs (id, event) VALUES (1, 'login')");

            $dumper = (new PdoSqliteDumper)
                ->setDbName($sourceDb)
                ->excludeTables(['audit_logs']);

            $dumper->dumpToFile($dumpFile);

            $sql = file_get_contents($dumpFile);
            $this->assertNotFalse($sql);
            $this->assertStringContainsString('CREATE TABLE villages', $sql);
            $this->assertStringNotContainsString('audit_logs', $sql);

            $restorePdo = new PDO('sqlite:'.$restoredDb, null, null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);
            $restorePdo->exec($sql);

            $rows = $restorePdo->query('SELECT id, name, note FROM villages ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
            $this->assertCount(2, $rows);
            $this->assertSame("Desa Alenangka's", $rows[0]['name']);
            $this->assertNull($rows[0]['note']);
            $this->assertSame('Catatan resmi', $rows[1]['note']);
        } finally {
            @unlink($sourceDb);
            @unlink($dumpFile);
            @unlink($restoredDb);
        }
    }

    public function test_db_dumper_factory_accepts_pdo_mysql_dumper_extension(): void
    {
        DbDumperFactory::extend('mysql', fn () => new PdoMySqlDumper);

        config()->set('database.connections.mysql_backup_test', [
            'driver' => 'mysql',
            'host' => '127.0.0.1',
            'port' => 3306,
            'database' => 'desa_test',
            'username' => 'root',
            'password' => 'secret',
            'charset' => 'utf8mb4',
        ]);

        $dumper = DbDumperFactory::createFromConnection('mysql_backup_test');

        $this->assertInstanceOf(PdoMySqlDumper::class, $dumper);
        $this->assertSame('desa_test', $dumper->getDbName());
    }
}
