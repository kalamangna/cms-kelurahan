<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->string('signer_nip', 30)->nullable()->after('signer_position');
            $table->string('signer_rank', 120)->nullable()->after('signer_nip');
            $table->string('signer_mandate', 100)->nullable()->after('signer_rank');
        });
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn(['signer_nip', 'signer_rank', 'signer_mandate']);
        });
    }
};
