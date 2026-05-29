<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('task_id')->nullable()->constrained('tasks')->cascadeOnDelete();
            $table->string('reviewer_role', 100);
            $table->string('review_type', 50)->nullable();
            $table->string('verdict', 50)->nullable();
            $table->text('feedback')->nullable();
            $table->timestampTz('reviewed_at')->useCurrent();
            $table->timestamps();

            $table->index('task_id', 'idx_reviews_task');
        });

        DB::statement("ALTER TABLE reviews ALTER COLUMN id SET DEFAULT gen_random_uuid()");
        DB::statement("ALTER TABLE reviews ADD CONSTRAINT reviews_verdict_check CHECK (verdict IN ('approved','approved_with_changes','rejected'))");
        DB::statement("ALTER TABLE reviews ADD CONSTRAINT reviews_review_type_check CHECK (review_type IN ('code','design','content','architecture','security'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
