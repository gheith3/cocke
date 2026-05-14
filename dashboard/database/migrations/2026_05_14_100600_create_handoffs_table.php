<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('handoffs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('task_id')->nullable()->constrained('tasks')->cascadeOnDelete();
            $table->string('from_role', 100);
            $table->string('to_role', 100);
            $table->text('context')->nullable();
            $table->text('acceptance_criteria')->nullable();
            $table->string('status', 50)->default('pending');
            $table->timestamps();
            $table->timestampTz('accepted_at')->nullable();

            $table->index('task_id', 'idx_handoffs_task');
        });

        DB::statement("ALTER TABLE handoffs ALTER COLUMN id SET DEFAULT gen_random_uuid()");
        DB::statement("ALTER TABLE handoffs ADD CONSTRAINT handoffs_status_check CHECK (status IN ('pending','accepted','rejected'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('handoffs');
    }
};
