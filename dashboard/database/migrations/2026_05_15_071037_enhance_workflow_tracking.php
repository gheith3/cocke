<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->text('summary')->nullable()->after('description');
            $table->jsonb('deliverables')->nullable()->after('summary');
            $table->jsonb('links')->nullable()->after('deliverables');
            $table->text('blockers')->nullable()->after('links');
            $table->string('branch')->nullable()->after('blockers');
            $table->string('pr_url')->nullable()->after('branch');
            $table->string('commit_sha', 40)->nullable()->after('pr_url');
        });

        Schema::table('project_milestones', function (Blueprint $table) {
            $table->text('summary')->nullable()->after('description');
            $table->string('owner_role')->nullable()->after('summary');
            $table->jsonb('task_ids')->nullable()->after('owner_role');
            $table->jsonb('acceptance_criteria')->nullable()->after('task_ids');
        });

        Schema::table('decisions', function (Blueprint $table) {
            $table->jsonb('tags')->nullable()->after('impact');
        });

        Schema::table('handoffs', function (Blueprint $table) {
            if (! Schema::hasColumn('handoffs', 'context')) {
                $table->text('context')->nullable();
            }
            if (! Schema::hasColumn('handoffs', 'expected_deliverable')) {
                $table->text('expected_deliverable')->nullable();
            }
        });

        Schema::table('reviews', function (Blueprint $table) {
            if (! Schema::hasColumn('reviews', 'checklist')) {
                $table->jsonb('checklist')->nullable();
            }
            if (! Schema::hasColumn('reviews', 'severity')) {
                $table->string('severity')->nullable();
            }
        });

        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'launch_summary')) {
                $table->text('launch_summary')->nullable();
            }
            if (! Schema::hasColumn('projects', 'metrics')) {
                $table->jsonb('metrics')->nullable();
            }
            if (! Schema::hasColumn('projects', 'retrospective')) {
                $table->text('retrospective')->nullable();
            }
        });

        DB::statement(<<<'SQL'
CREATE OR REPLACE FUNCTION fahim_set_completed_at() RETURNS trigger AS $$
BEGIN
    IF NEW.status = 'completed' AND (OLD.status IS NULL OR OLD.status <> 'completed') THEN
        NEW.completed_at := COALESCE(NEW.completed_at, NOW());
    END IF;
    IF NEW.status NOT IN ('completed') THEN
        NEW.completed_at := NULL;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;
SQL);

        DB::statement('DROP TRIGGER IF EXISTS trg_tasks_completed_at ON tasks;');
        DB::statement('CREATE TRIGGER trg_tasks_completed_at BEFORE UPDATE ON tasks FOR EACH ROW EXECUTE FUNCTION fahim_set_completed_at();');
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS trg_tasks_completed_at ON tasks;');
        DB::statement('DROP FUNCTION IF EXISTS fahim_set_completed_at();');

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['summary', 'deliverables', 'links', 'blockers', 'branch', 'pr_url', 'commit_sha']);
        });

        Schema::table('project_milestones', function (Blueprint $table) {
            $table->dropColumn(['summary', 'owner_role', 'task_ids', 'acceptance_criteria']);
        });

        Schema::table('decisions', function (Blueprint $table) {
            $table->dropColumn('tags');
        });

        Schema::table('handoffs', function (Blueprint $table) {
            $table->dropColumn(['context', 'expected_deliverable']);
        });

        Schema::table('reviews', function (Blueprint $table) {
            $table->dropColumn(['checklist', 'severity']);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['launch_summary', 'metrics', 'retrospective']);
        });
    }
};
