<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->nullable()->constrained('projects')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type', 50)->nullable();
            $table->string('owner_role', 100);
            $table->string('status', 50)->default('todo');
            $table->string('priority', 20)->default('normal');
            $table->timestampTz('deadline')->nullable();
            $table->decimal('estimated_hours', 8, 2)->nullable();
            $table->decimal('actual_hours', 8, 2)->nullable();
            $table->uuid('parent_task_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->timestampTz('completed_at')->nullable();

            $table->index('owner_role', 'idx_tasks_owner');
            $table->index('priority',   'idx_tasks_priority');
            $table->index('project_id', 'idx_tasks_project');
            $table->index('status',     'idx_tasks_status');
        });

        // Self-referencing FK added after table exists
        DB::statement("ALTER TABLE tasks ADD CONSTRAINT tasks_parent_task_id_foreign FOREIGN KEY (parent_task_id) REFERENCES tasks(id) ON DELETE SET NULL");

        DB::statement("ALTER TABLE tasks ALTER COLUMN id SET DEFAULT gen_random_uuid()");
        DB::statement("ALTER TABLE tasks ADD CONSTRAINT tasks_priority_check CHECK (priority IN ('critical','high','normal','low'))");
        DB::statement("ALTER TABLE tasks ADD CONSTRAINT tasks_type_check CHECK (type IN ('feature','bug','design','content','infra','research','review','other'))");
        DB::statement("ALTER TABLE tasks ADD CONSTRAINT tasks_status_check CHECK (status IN ('todo','in_progress','blocked','review','completed','cancelled'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks');
    }
};
