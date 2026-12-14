<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('information_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelurahan_id')->constrained('kelurahans')->cascadeOnDelete();
            $table->string('ticket_number', 32)->unique();
            $table->string('applicant_name');
            $table->string('applicant_phone', 30);
            $table->string('applicant_email')->nullable();
            $table->text('applicant_address');
            $table->text('information_requested');
            $table->text('purpose');
            $table->string('delivery_format', 30)->default('Digital');
            $table->string('delivery_method', 50)->default('Email');
            $table->string('status', 30)->default('Menunggu')->index();
            $table->text('response_note')->nullable();
            $table->string('response_file')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('information_requests');
    }
};
