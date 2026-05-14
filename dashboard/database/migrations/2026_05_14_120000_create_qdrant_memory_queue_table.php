<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (! Schema::hasTable('qdrant_memory_queue')) {
            Schema::create('qdrant_memory_queue', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->timestampTz('created_at')->default(DB::raw('NOW()'));
                $table->text('content');
                $table->jsonb('metadata')->default(DB::raw("'{}'::jsonb"));
                $table->timestampTz('processed_at')->nullable();
                $table->text('error')->nullable();
            });

            DB::statement("CREATE INDEX IF NOT EXISTS idx_qdrant_memory_queue_unprocessed ON qdrant_memory_queue (created_at) WHERE processed_at IS NULL");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('qdrant_memory_queue');
    }
};
