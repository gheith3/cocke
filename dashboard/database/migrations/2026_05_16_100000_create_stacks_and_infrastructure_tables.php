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
        // STACKS — reusable tech stack templates
        // (e.g. Laravel + Filament, Next.js, Flutter, RN Expo, .NET Core)
        // ============================================================
        Schema::create('stacks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug', 120)->unique();
            $table->string('name', 200);
            $table->string('category', 60); // api_backend, dashboard, web_frontend, mobile_app, desktop_app, fullstack
            $table->text('description')->nullable();
            $table->string('language', 60)->nullable();           // PHP, TypeScript, Dart, C#, Kotlin, Swift
            $table->string('framework', 100)->nullable();         // Laravel 11, Next.js 14, Flutter 3.x
            $table->string('package_manager', 60)->nullable();    // composer, npm, pnpm, pub, dotnet
            $table->string('instructions_file', 255)->nullable(); // path in Templates/ e.g. LaravelWithFilament.md
            $table->jsonb('default_dependencies')->nullable();    // ["filament/filament:^3.0", ...]
            $table->jsonb('default_env_vars')->nullable();        // [{name, default, required, description}]
            $table->jsonb('default_ports')->nullable();           // [{name:"web", port:8000}]
            $table->jsonb('dockerfile_template')->nullable();     // template file ref or inline
            $table->jsonb('ci_template')->nullable();             // github actions template ref
            $table->jsonb('metadata')->nullable();                // anything else
            $table->boolean('is_active')->default(true);
            $table->string('icon', 80)->nullable();               // heroicon name
            $table->string('color', 30)->nullable();              // tailwind color
            $table->timestamps();

            $table->index('category', 'idx_stacks_category');
            $table->index('is_active', 'idx_stacks_active');
        });
        DB::statement("ALTER TABLE stacks ALTER COLUMN id SET DEFAULT gen_random_uuid()");
        DB::statement("ALTER TABLE stacks ADD CONSTRAINT stacks_category_check CHECK (category IN ('api_backend','dashboard','api_with_dashboard','web_frontend','mobile_app','desktop_app','fullstack','cli','library','infra'))");

        // ============================================================
        // INFRASTRUCTURE COMPONENTS — reusable infra pieces
        // (Postgres 16, Redis 7, MinIO, Mailpit, RabbitMQ, Meilisearch)
        // ============================================================
        Schema::create('infrastructure_components', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('slug', 120)->unique();
            $table->string('name', 200);
            $table->string('category', 60); // database, cache, storage, queue, search, mail, monitoring, vector_db
            $table->string('version', 40)->nullable();
            $table->text('description')->nullable();
            $table->string('docker_image', 200)->nullable();      // postgres:16-alpine
            $table->jsonb('default_ports')->nullable();           // [{name:"db", port:5432}]
            $table->jsonb('default_env_vars')->nullable();        // [{name, default, required}]
            $table->jsonb('default_volumes')->nullable();         // ["pgdata:/var/lib/postgresql/data"]
            $table->jsonb('compose_template')->nullable();        // inline compose service definition
            $table->string('instructions_file', 255)->nullable(); // Templates/Postgres16.md
            $table->jsonb('metadata')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('icon', 80)->nullable();
            $table->string('color', 30)->nullable();
            $table->timestamps();

            $table->index('category', 'idx_infra_category');
            $table->index('is_active', 'idx_infra_active');
        });
        DB::statement("ALTER TABLE infrastructure_components ALTER COLUMN id SET DEFAULT gen_random_uuid()");
        DB::statement("ALTER TABLE infrastructure_components ADD CONSTRAINT infra_category_check CHECK (category IN ('database','cache','storage','queue','search','mail','monitoring','vector_db','realtime','other'))");

        // ============================================================
        // PROJECT_STACKS — pivot: which stacks a project uses
        // ============================================================
        Schema::create('project_stacks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignUuid('stack_id')->constrained('stacks')->cascadeOnDelete();
            $table->string('component_role', 60);  // primary_api, admin_dashboard, mobile_app, web_site, etc.
            $table->string('component_name', 200);  // friendly name like "Admin Dashboard" or "Driver App"
            $table->string('repo_subpath', 200)->nullable(); // null for single-repo, "apps/dashboard" for monorepo
            $table->jsonb('overrides')->nullable();          // override default_env_vars/deps for this project
            $table->jsonb('extra_dependencies')->nullable(); // project-specific extras
            $table->integer('order')->default(0);
            $table->timestamps();

            $table->index('project_id', 'idx_project_stacks_project');
            $table->index('stack_id', 'idx_project_stacks_stack');
            $table->unique(['project_id', 'component_role'], 'idx_project_stacks_unique_role');
        });
        DB::statement("ALTER TABLE project_stacks ALTER COLUMN id SET DEFAULT gen_random_uuid()");

        // ============================================================
        // PROJECT_INFRASTRUCTURE — pivot: which infra a project needs
        // ============================================================
        Schema::create('project_infrastructure', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignUuid('infrastructure_component_id')->constrained('infrastructure_components')->cascadeOnDelete();
            $table->string('alias', 100)->nullable();       // friendly alias like "main_db" or "cache_layer"
            $table->jsonb('overrides')->nullable();         // override env vars / ports
            $table->boolean('is_managed')->default(true);   // true = we provision it, false = external (e.g. Neon, Upstash)
            $table->string('external_provider', 100)->nullable(); // "Neon", "Upstash", "AWS RDS"
            $table->integer('order')->default(0);
            $table->timestamps();

            $table->index('project_id', 'idx_project_infra_project');
            $table->index('infrastructure_component_id', 'idx_project_infra_component');
        });
        DB::statement("ALTER TABLE project_infrastructure ALTER COLUMN id SET DEFAULT gen_random_uuid()");
    }

    public function down(): void
    {
        Schema::dropIfExists('project_infrastructure');
        Schema::dropIfExists('project_stacks');
        Schema::dropIfExists('infrastructure_components');
        Schema::dropIfExists('stacks');
    }
};
