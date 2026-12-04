<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('officials', function (Blueprint $table) {
            $table->string('nip', 30)->nullable()->after('name');
            $table->text('nik')->nullable()->after('nip');
            $table->string('rank', 120)->nullable()->after('position');
            $table->string('eselon', 20)->nullable()->after('rank');
            $table->boolean('is_plt')->default(false)->after('eselon');
            $table->string('source', 20)->default('manual')->after('is_plt');
            $table->string('simpeg_jabatan_id', 50)->nullable()->after('source');
            $table->timestamp('synced_at')->nullable()->after('simpeg_jabatan_id');

            $table->index(['kelurahan_id', 'nip'], 'officials_kelurahan_nip_index');
            $table->index(['kelurahan_id', 'source'], 'officials_kelurahan_source_index');
        });
    }

    public function down(): void
    {
        Schema::table('officials', function (Blueprint $table) {
            $table->dropIndex('officials_kelurahan_nip_index');
            $table->dropIndex('officials_kelurahan_source_index');
            $table->dropColumn([
                'nip',
                'nik',
                'rank',
                'eselon',
                'is_plt',
                'source',
                'simpeg_jabatan_id',
                'synced_at',
            ]);
        });
    }
};
