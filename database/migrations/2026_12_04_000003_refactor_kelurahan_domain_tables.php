<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('families') && Schema::hasColumn('families', 'dusun_id')) {
            Schema::table('families', function (Blueprint $table) {
                $table->dropForeign(['dusun_id']);
            });
        }

        if (Schema::hasTable('citizens') && Schema::hasColumn('citizens', 'dusun_id')) {
            Schema::table('citizens', function (Blueprint $table) {
                $table->dropForeign(['dusun_id']);
                if (Schema::hasIndex('citizens', 'citizens_dusun_id_index')) {
                    $table->dropIndex('citizens_dusun_id_index');
                }
            });
        }

        if (Schema::hasTable('dusuns') && ! Schema::hasTable('lingkungans')) {
            Schema::rename('dusuns', 'lingkungans');
        }

        if (Schema::hasTable('lingkungans')) {
            Schema::table('lingkungans', function (Blueprint $table) {
                if (! Schema::hasColumn('lingkungans', 'head_phone')) {
                    $table->string('head_phone', 30)->nullable()->after('head_name');
                }
                if (! Schema::hasColumn('lingkungans', 'rt_rw_directory')) {
                    $table->json('rt_rw_directory')->nullable()->after('total_rw');
                }
                if (! Schema::hasColumn('lingkungans', 'show_public_contacts')) {
                    $table->boolean('show_public_contacts')->default(true)->after('rt_rw_directory');
                }
            });
        }

        if (Schema::hasTable('families') && Schema::hasColumn('families', 'dusun_id')) {
            Schema::table('families', function (Blueprint $table) {
                $table->renameColumn('dusun_id', 'lingkungan_id');
            });

            Schema::table('families', function (Blueprint $table) {
                $table->foreign('lingkungan_id')->references('id')->on('lingkungans')->nullOnDelete();
            });
        }

        if (Schema::hasTable('citizens') && Schema::hasColumn('citizens', 'dusun_id')) {
            Schema::table('citizens', function (Blueprint $table) {
                $table->renameColumn('dusun_id', 'lingkungan_id');
            });

            Schema::table('citizens', function (Blueprint $table) {
                $table->foreign('lingkungan_id')->references('id')->on('lingkungans')->nullOnDelete();
                $table->index('lingkungan_id');
            });
        }

        if (Schema::hasTable('village_potentials') && ! Schema::hasTable('kelurahan_potentials')) {
            Schema::rename('village_potentials', 'kelurahan_potentials');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kelurahan_potentials') && ! Schema::hasTable('village_potentials')) {
            Schema::rename('kelurahan_potentials', 'village_potentials');
        }

        if (Schema::hasTable('citizens') && Schema::hasColumn('citizens', 'lingkungan_id')) {
            Schema::table('citizens', function (Blueprint $table) {
                $table->dropForeign(['lingkungan_id']);
                if (Schema::hasIndex('citizens', 'citizens_lingkungan_id_index')) {
                    $table->dropIndex('citizens_lingkungan_id_index');
                }
            });
            Schema::table('citizens', function (Blueprint $table) {
                $table->renameColumn('lingkungan_id', 'dusun_id');
            });
        }

        if (Schema::hasTable('families') && Schema::hasColumn('families', 'lingkungan_id')) {
            Schema::table('families', function (Blueprint $table) {
                $table->dropForeign(['lingkungan_id']);
            });
            Schema::table('families', function (Blueprint $table) {
                $table->renameColumn('lingkungan_id', 'dusun_id');
            });
        }

        if (Schema::hasTable('lingkungans')) {
            Schema::table('lingkungans', function (Blueprint $table) {
                foreach (['head_phone', 'rt_rw_directory', 'show_public_contacts'] as $col) {
                    if (Schema::hasColumn('lingkungans', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });

            if (! Schema::hasTable('dusuns')) {
                Schema::rename('lingkungans', 'dusuns');
            }
        }

        if (Schema::hasTable('families') && Schema::hasColumn('families', 'dusun_id')) {
            Schema::table('families', function (Blueprint $table) {
                $table->foreign('dusun_id')->references('id')->on('dusuns')->nullOnDelete();
            });
        }

        if (Schema::hasTable('citizens') && Schema::hasColumn('citizens', 'dusun_id')) {
            Schema::table('citizens', function (Blueprint $table) {
                $table->foreign('dusun_id')->references('id')->on('dusuns')->nullOnDelete();
                $table->index('dusun_id');
            });
        }
    }
};
