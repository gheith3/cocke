<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_worktrees', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignUuid('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->string('owner_role', 120);
            $table->string('branch_name');
            $table->string('base_branch', 120)->default('develop');
            $table->text('absolute_path');
            $table->string('head_sha', 64)->nullable();
            $table->boolean('is_dirty')->default(false);
            $table->boolean('is_active')->default(true);
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'is_active'], 'idx_worktrees_project_active');
            $table->index('task_id', 'idx_worktrees_task');
            $table->unique(['project_id', 'branch_name'], 'idx_worktrees_project_branch');
        });

        DB::statement("ALTER TABLE project_worktrees ALTER COLUMN id SET DEFAULT gen_random_uuid()");
    }

    public function down(): void
    {
        Schema::dropIfExists('project_worktrees');
    }
};
