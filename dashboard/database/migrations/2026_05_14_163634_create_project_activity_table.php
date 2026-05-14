<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_activity', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->foreignUuid('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('role', 120)->nullable();
            $table->string('event_type', 60);
            $table->text('message');
            $table->jsonb('payload')->nullable();
            $table->timestampTz('occurred_at')->useCurrent();

            $table->index(['project_id', 'occurred_at'], 'idx_project_activity_project_time');
            $table->index('event_type', 'idx_project_activity_event_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_activity');
    }
};
