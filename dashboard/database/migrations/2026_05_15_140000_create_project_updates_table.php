<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_updates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('title');
            $table->text('description');
            $table->string('kind', 32)->default('feedback');
            $table->string('priority', 16)->default('normal');
            $table->string('status', 24)->default('pending');
            $table->string('suggested_role', 64)->nullable();
            $table->string('requested_by', 64)->default('owner');
            $table->jsonb('attachments')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->text('resolution_notes')->nullable();
            $table->timestampTz('converted_at')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->timestampTz('deferred_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_id', 'status'], 'idx_project_updates_project_status');
            $table->index('kind', 'idx_project_updates_kind');
            $table->index('priority', 'idx_project_updates_priority');
        });

        DB::statement("ALTER TABLE project_updates ALTER COLUMN id SET DEFAULT gen_random_uuid()");
        DB::statement("ALTER TABLE project_updates ADD CONSTRAINT project_updates_kind_check CHECK (kind IN ('design','content','security','bug','feature','copy','seo','performance','accessibility','infra','marketing','feedback','other'))");
        DB::statement("ALTER TABLE project_updates ADD CONSTRAINT project_updates_priority_check CHECK (priority IN ('critical','high','normal','low'))");
        DB::statement("ALTER TABLE project_updates ADD CONSTRAINT project_updates_status_check CHECK (status IN ('pending','converting','converted','in_progress','done','deferred','cancelled'))");

        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignUuid('update_id')
                ->nullable()
                ->after('parent_task_id')
                ->constrained('project_updates')
                ->nullOnDelete();

            $table->index('update_id', 'idx_tasks_update_id');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['update_id']);
            $table->dropIndex('idx_tasks_update_id');
            $table->dropColumn('update_id');
        });

        Schema::dropIfExists('project_updates');
    }
};
