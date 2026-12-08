<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('kelurahan_potentials')
            ->whereIn('category', ['UMKM', 'Industri Kreatif'])
            ->update(['category' => 'UMKM & Ekonomi Kreatif']);
    }

    public function down(): void
    {
        // Penggabungan kategori UMKM dan Industri Kreatif bersifat satu arah.
    }
};
