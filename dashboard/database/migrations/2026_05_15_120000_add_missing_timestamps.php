<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // task_events — audit log table, models use occurred_at
        // Add timestamps for Laravel compatibility, but keep occurred_at as the canonical time
        if (! Schema::hasColumn('task_events', 'created_at')) {
            Schema::table('task_events', function (Blueprint $table) {
                $table->timestampTz('created_at')->nullable()->after('occurred_at');
                $table->timestampTz('updated_at')->nullable()->after('created_at');
            });
        }

        // qdrant_memory_queue — missing updated_at
        if (! Schema::hasColumn('qdrant_memory_queue', 'updated_at')) {
            Schema::table('qdrant_memory_queue', function (Blueprint $table) {
                $table->timestampTz('updated_at')->nullable()->after('created_at');
            });
        }
    }

    public function down(): void
    {
        Schema::table('task_events', function (Blueprint $table) {
            $table->dropColumn(['created_at', 'updated_at']);
        });

        Schema::table('qdrant_memory_queue', function (Blueprint $table) {
            $table->dropColumn('updated_at');
        });
    }
};
