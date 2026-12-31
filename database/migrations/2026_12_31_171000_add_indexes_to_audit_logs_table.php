<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('audit_logs')) {
            Schema::table('audit_logs', function (Blueprint $table): void {
                $table->index('created_at', 'audit_logs_created_at_index');
                $table->index('event', 'audit_logs_event_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('audit_logs')) {
            Schema::table('audit_logs', function (Blueprint $table): void {
                $table->dropIndex('audit_logs_created_at_index');
                $table->dropIndex('audit_logs_event_index');
            });
        }
    }
};
