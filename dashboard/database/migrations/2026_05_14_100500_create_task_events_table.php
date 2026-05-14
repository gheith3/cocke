<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('task_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('task_id')->nullable()->constrained('tasks')->cascadeOnDelete();
            $table->string('event_type', 100);
            $table->string('actor_role', 100);
            $table->jsonb('payload')->default(DB::raw("'{}'::jsonb"));
            $table->timestampTz('occurred_at')->useCurrent();

            $table->index('task_id',     'idx_events_task');
            $table->index('occurred_at', 'idx_events_time');
            $table->index('event_type',  'idx_events_type');
        });

        DB::statement("ALTER TABLE task_events ALTER COLUMN id SET DEFAULT gen_random_uuid()");
        DB::statement("ALTER TABLE task_events ADD CONSTRAINT task_events_event_type_check CHECK (event_type IN ('created','started','status_changed','blocked','unblocked','handoff','review_requested','review_passed','review_failed','completed','cancelled','reopened'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('task_events');
    }
};
