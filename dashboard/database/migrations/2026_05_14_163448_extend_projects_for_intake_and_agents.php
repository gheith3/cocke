<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('slug', 120)->unique()->nullable()->after('name');
            $table->text('overview')->nullable()->after('description');
            $table->text('vision')->nullable()->after('overview');
            $table->jsonb('goals')->nullable()->after('vision');
            $table->text('target_audience')->nullable()->after('goals');
            $table->jsonb('success_criteria')->nullable()->after('target_audience');
            $table->jsonb('constraints')->nullable()->after('success_criteria');
            $table->jsonb('references')->nullable()->after('constraints');
            $table->jsonb('inspiration_links')->nullable()->after('references');
            $table->text('design_overview')->nullable()->after('inspiration_links');
            $table->jsonb('design_screenshots')->nullable()->after('design_overview');
            $table->jsonb('docs_links')->nullable()->after('design_screenshots');
            $table->jsonb('acceptance_criteria')->nullable()->after('docs_links');
            $table->string('repo_url', 500)->nullable()->after('acceptance_criteria');
            $table->string('staging_url', 500)->nullable()->after('repo_url');
            $table->string('production_url', 500)->nullable()->after('staging_url');
            $table->string('agent_status', 50)->default('draft')->after('production_url');
            $table->string('current_phase', 120)->nullable()->after('agent_status');
            $table->string('current_role', 120)->nullable()->after('current_phase');
            $table->timestamp('started_at')->nullable()->after('current_role');
            $table->timestamp('completed_at')->nullable()->after('started_at');

            $table->index('slug', 'idx_projects_slug');
            $table->index('agent_status', 'idx_projects_agent_status');
        });

        DB::statement("ALTER TABLE projects ADD CONSTRAINT projects_agent_status_check CHECK (agent_status IN ('draft','queued','planning','designing','building','testing','deploying','launched','paused'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE projects DROP CONSTRAINT IF EXISTS projects_agent_status_check');

        Schema::table('projects', function (Blueprint $table) {
            $table->dropIndex('idx_projects_slug');
            $table->dropIndex('idx_projects_agent_status');
            $table->dropColumn([
                'slug',
                'overview',
                'vision',
                'goals',
                'target_audience',
                'success_criteria',
                'constraints',
                'references',
                'inspiration_links',
                'design_overview',
                'design_screenshots',
                'docs_links',
                'acceptance_criteria',
                'repo_url',
                'staging_url',
                'production_url',
                'agent_status',
                'current_phase',
                'current_role',
                'started_at',
                'completed_at',
            ]);
        });
    }
};
