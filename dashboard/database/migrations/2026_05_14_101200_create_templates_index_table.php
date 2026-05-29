<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('templates_index', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('type', 100)->nullable();
            $table->text('file_path');
            $table->text('description')->nullable();
            $table->jsonb('tags')->default(DB::raw("'[]'::jsonb"));
            $table->integer('usage_count')->default(0);
            $table->timestampTz('last_used_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement("ALTER TABLE templates_index ALTER COLUMN id SET DEFAULT gen_random_uuid()");
    }

    public function down(): void
    {
        Schema::dropIfExists('templates_index');
    }
};
