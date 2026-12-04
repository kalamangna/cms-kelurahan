<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Daftar tabel tenant yang membutuhkan kolom kelurahan_id.
     *
     * @var list<string>
     */
    private array $tenantTables = [
        'users',
        'settings',
        'letter_sequences',
        'posts',
        'categories',
        'announcements',
        'galleries',
        'popup_infographics',
        'officials',
        'institutions',
        'village_potentials',
        'public_facilities',
        'dusuns',
        'families',
        'citizens',
        'services',
        'service_requests',
        'complaints',
        'guest_books',
        'documents',
        'datasets',
        'publications',
        'statistic_categories',
        'statistic_indicators',
        'statistic_data',
        'visitor_logs',
        'audit_logs',
    ];

    /**
     * Unique constraint tunggal lama yang harus diubah menjadi komposit bersama kelurahan_id.
     *
     * @var array<string, string>
     */
    private array $compositeUniques = [
        'settings' => 'key',
        'letter_sequences' => 'year',
        'categories' => 'slug',
        'posts' => 'slug',
        'announcements' => 'slug',
        'services' => 'slug',
        'institutions' => 'slug',
        'village_potentials' => 'slug',
        'public_facilities' => 'slug',
        'documents' => 'slug',
        'datasets' => 'slug',
        'publications' => 'slug',
        'statistic_categories' => 'slug',
        'statistic_indicators' => 'slug',
        'dusuns' => 'name',
        'families' => 'kk_number',
        'citizens' => 'nik',
    ];

    public function up(): void
    {
        foreach ($this->tenantTables as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            if (! Schema::hasColumn($tableName, 'kelurahan_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->foreignId('kelurahan_id')
                        ->nullable()
                        ->after('id')
                        ->constrained('kelurahans')
                        ->cascadeOnDelete();
                });
            }
        }

        foreach ($this->compositeUniques as $tableName => $column) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, $column)) {
                continue;
            }

            $oldIndex = "{$tableName}_{$column}_unique";

            Schema::table($tableName, function (Blueprint $table) use ($tableName, $column, $oldIndex) {
                if (Schema::hasIndex($tableName, $oldIndex)) {
                    $table->dropUnique($oldIndex);
                }

                $table->unique(['kelurahan_id', $column], "{$tableName}_kelurahan_{$column}_unique");
            });
        }
    }

    public function down(): void
    {
        foreach ($this->compositeUniques as $tableName => $column) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $newIndex = "{$tableName}_kelurahan_{$column}_unique";

            Schema::table($tableName, function (Blueprint $table) use ($tableName, $column, $newIndex) {
                if (Schema::hasIndex($tableName, $newIndex)) {
                    $table->dropUnique($newIndex);
                }

                $table->unique($column);
            });
        }

        foreach (array_reverse($this->tenantTables) as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'kelurahan_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropConstrainedForeignId('kelurahan_id');
                });
            }
        }
    }
};
