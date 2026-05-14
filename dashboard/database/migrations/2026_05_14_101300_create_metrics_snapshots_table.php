<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('metrics_snapshots', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->timestampTz('captured_at')->useCurrent();
            $table->string('source', 50);
            $table->string('metric', 100);
            $table->decimal('value', 20, 4)->nullable();
            $table->text('value_text')->nullable();
            $table->jsonb('payload')->nullable();

            $table->index(['captured_at'],         'idx_metrics_snapshots_captured');
            $table->index(['metric', 'captured_at'], 'idx_metrics_snapshots_metric');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('metrics_snapshots');
    }
};
