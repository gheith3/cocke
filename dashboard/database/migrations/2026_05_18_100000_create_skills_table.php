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
        // SKILLS — reusable, stack/role-aware playbooks an agent uses
        // ============================================================
        //
        // A "skill" is a focused recipe an AI agent can apply on a
        // task. Skills are FILTERED into each project's agent_prompt
        // based on the project's stacks + the receiving role.
        //
        // Examples:
        //   - role=Backend-Developer + stack=laravel-*  -> "Add a Filament Resource"
        //   - role=Mobile-Developer  + stack=flutter-*  -> "Add a screen with Riverpod"
        //   - role=null              + stack=null       -> "Write a great PR description"
        //   - role=DevOps-Engineer   + stack=null       -> "Apply branch protection via gh"
        //
        // role=NULL means "any role". stack_id=NULL means "any stack".
        // Both filters are AND-ed when matching to a (role, stack) pair.
        Schema::create('skills', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug', 160)->unique();
            $table->string('name', 200);

            // Filters
            $table->string('role', 60)->nullable();      // matches App\Enums\Role values (e.g. 'Backend-Developer')
            $table->foreignUuid('stack_id')->nullable()->constrained('stacks')->nullOnDelete();
            $table->string('category', 60);              // crud, auth, design, testing, deployment, git, performance, ux, content, infra

            // Body
            $table->text('when_to_use')->nullable();     // 1-2 sentences shown in the prompt index
            $table->text('description')->nullable();     // longer pitch (optional)
            $table->longText('instructions')->nullable();// markdown — the actual recipe
            $table->longText('checklist')->nullable();   // markdown — verification list
            $table->longText('examples')->nullable();    // markdown — code samples / references

            // Ranking + meta
            $table->integer('priority')->default(50);    // 0..100, higher = surfaces first in prompts
            $table->boolean('is_active')->default(true);
            $table->integer('version')->default(1);
            $table->jsonb('tags')->nullable();           // ["filament","resource","admin"]
            $table->jsonb('metadata')->nullable();

            $table->timestamps();

            $table->index('role', 'idx_skills_role');
            $table->index('stack_id', 'idx_skills_stack');
            $table->index('category', 'idx_skills_category');
            $table->index('is_active', 'idx_skills_active');
            $table->index(['role', 'stack_id'], 'idx_skills_role_stack');
        });
        DB::statement("ALTER TABLE skills ALTER COLUMN id SET DEFAULT gen_random_uuid()");

        // ============================================================
        // SKILL_OUTCOMES — feedback loop from completed tasks
        // ============================================================
        // Tracks which skills produced successful work so weak skills
        // can be rewritten / demoted over time.
        Schema::create('skill_outcomes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->foreignUuid('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->foreignUuid('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('role', 60)->nullable();
            $table->boolean('success')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index('skill_id', 'idx_skill_outcomes_skill');
            $table->index('task_id', 'idx_skill_outcomes_task');
            $table->index('success', 'idx_skill_outcomes_success');
        });
        DB::statement("ALTER TABLE skill_outcomes ALTER COLUMN id SET DEFAULT gen_random_uuid()");
    }

    public function down(): void
    {
        Schema::dropIfExists('skill_outcomes');
        Schema::dropIfExists('skills');
    }
};
