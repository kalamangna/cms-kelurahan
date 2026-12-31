<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_recap_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('kelurahan_id')->constrained('kelurahans')->cascadeOnDelete();
            $table->string('module', 40)->index();
            $table->string('title');
            $table->string('period_label');
            $table->json('filters')->nullable();
            $table->unsignedInteger('total_rows')->default(0);
            $table->string('signed_pdf_path');
            $table->string('signed_pdf_hash', 64);
            $table->string('verification_token', 64)->unique();
            $table->foreignId('signer_official_id')->nullable()->constrained('officials')->nullOnDelete();
            $table->string('signer_name');
            $table->string('signer_position');
            $table->string('signer_nik_masked', 32);
            $table->foreignId('signed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('signed_at');
            $table->boolean('is_mock')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_recap_documents');
    }
};
