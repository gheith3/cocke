<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('decisions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignUuid('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->text('decision');
            $table->text('rationale')->nullable();
            $table->text('alternatives')->nullable();
            $table->string('decided_by_role', 100);
            $table->string('impact', 50)->nullable();
            $table->string('status', 50)->default('active');
            $table->timestampTz('decided_at')->useCurrent();
            $table->timestamps();
            $table->softDeletes();

            $table->index('project_id', 'idx_decisions_project');
        });

        DB::statement("ALTER TABLE decisions ALTER COLUMN id SET DEFAULT gen_random_uuid()");
        DB::statement("ALTER TABLE decisions ADD CONSTRAINT decisions_impact_check CHECK (impact IN ('low','medium','high','critical'))");
        DB::statement("ALTER TABLE decisions ADD CONSTRAINT decisions_status_check CHECK (status IN ('active','superseded','reverted'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('decisions');
    }
};
