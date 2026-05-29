<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('name');
            $table->string('type', 100)->nullable();
            $table->string('status', 50)->default('planning');
            $table->string('priority', 20)->default('normal');
            $table->decimal('budget', 14, 2)->nullable();
            $table->date('start_date')->nullable();
            $table->date('deadline')->nullable();
            $table->jsonb('tech_stack')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status', 'idx_projects_status');
            $table->index('priority', 'idx_projects_priority');
        });

        DB::statement("ALTER TABLE projects ALTER COLUMN id SET DEFAULT gen_random_uuid()");
        DB::statement("ALTER TABLE projects ADD CONSTRAINT projects_type_check CHECK (type IN ('web_app','mobile_app','website','design','marketing','infra','other'))");
        DB::statement("ALTER TABLE projects ADD CONSTRAINT projects_status_check CHECK (status IN ('planning','discovery','design','development','testing','deployment','launched','maintenance','archived'))");
        DB::statement("ALTER TABLE projects ADD CONSTRAINT projects_priority_check CHECK (priority IN ('critical','high','normal','low'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
