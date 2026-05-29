<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ============================================================
        // SKILL_USAGES — event log of "agent loaded this skill"
        // ============================================================
        //
        // Written by GetSkillTool every time an agent fetches a skill's
        // full body (the moment they decide to apply the recipe). Lets
        // us answer:
        //
        //   - Which skills get reached for on this project?
        //   - Which role uses which skill most?
        //   - How does usage correlate with success (join to skill_outcomes)?
        //
        // Distinct from skill_outcomes:
        //   - skill_usages  = USAGE signal (one row per fetch)
        //   - skill_outcomes = SUCCESS signal (one row per (skill, task) outcome)
        Schema::create('skill_usages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->foreignUuid('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignUuid('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->string('role', 60)->nullable();
            $table->string('action', 30)->default('fetched'); // 'fetched' (read recipe) | 'listed' (discovered in list)
            $table->jsonb('context')->nullable();             // optional extra: { source: 'mcp', client: 'opencode' }
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();

            $table->index('skill_id', 'idx_skill_usages_skill');
            $table->index('project_id', 'idx_skill_usages_project');
            $table->index('task_id', 'idx_skill_usages_task');
            $table->index('role', 'idx_skill_usages_role');
            $table->index('occurred_at', 'idx_skill_usages_time');
            $table->index(['project_id', 'skill_id'], 'idx_skill_usages_project_skill');
        });
        DB::statement("ALTER TABLE skill_usages ALTER COLUMN id SET DEFAULT gen_random_uuid()");
    }

    public function down(): void
    {
        Schema::dropIfExists('skill_usages');
    }
};
