<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_surveys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kelurahan_id')->constrained('kelurahans')->cascadeOnDelete();
            $table->foreignId('service_id')->nullable()->constrained('services')->nullOnDelete();
            $table->string('respondent_name');
            $table->string('gender', 20);
            $table->unsignedTinyInteger('age')->nullable();
            $table->string('education', 50)->nullable();
            $table->string('occupation', 50)->nullable();
            $table->unsignedTinyInteger('u1');
            $table->unsignedTinyInteger('u2');
            $table->unsignedTinyInteger('u3');
            $table->unsignedTinyInteger('u4');
            $table->unsignedTinyInteger('u5');
            $table->unsignedTinyInteger('u6');
            $table->unsignedTinyInteger('u7');
            $table->unsignedTinyInteger('u8');
            $table->unsignedTinyInteger('u9');
            $table->text('feedback')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_surveys');
    }
};
