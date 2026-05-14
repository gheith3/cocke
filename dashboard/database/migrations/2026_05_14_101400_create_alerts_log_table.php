<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('alerts_log', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->timestampTz('raised_at')->useCurrent();
            $table->string('severity', 20);
            $table->string('source', 50);
            $table->text('message');
            $table->jsonb('payload')->nullable();
            $table->timestampTz('resolved_at')->nullable();

            $table->index('raised_at', 'idx_alerts_log_raised');
        });

        DB::statement('CREATE INDEX idx_alerts_log_unresolved ON alerts_log (raised_at DESC) WHERE resolved_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('alerts_log');
    }
};
