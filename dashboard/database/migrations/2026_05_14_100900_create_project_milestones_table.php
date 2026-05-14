<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('project_milestones', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->nullable()->constrained('projects')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->date('target_date')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->string('status', 50)->default('pending');
            $table->timestamps();
            $table->softDeletes();

            $table->index('project_id', 'idx_milestones_project');
        });

        DB::statement("ALTER TABLE project_milestones ALTER COLUMN id SET DEFAULT gen_random_uuid()");
        DB::statement("ALTER TABLE project_milestones ADD CONSTRAINT project_milestones_status_check CHECK (status IN ('pending','in_progress','completed','missed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('project_milestones');
    }
};
