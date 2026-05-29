<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('time_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->foreignUuid('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('role', 100);
            $table->decimal('hours', 8, 2);
            $table->text('notes')->nullable();
            $table->timestampTz('logged_at')->useCurrent();
            $table->timestamps();

            $table->index('project_id', 'idx_time_logs_project');
            $table->index('task_id',    'idx_time_logs_task');
        });

        DB::statement("ALTER TABLE time_logs ALTER COLUMN id SET DEFAULT gen_random_uuid()");
    }

    public function down(): void
    {
        Schema::dropIfExists('time_logs');
    }
};
