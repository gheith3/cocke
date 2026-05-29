<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stacks', function (Blueprint $table) {
            $table->dropColumn([
                'default_dependencies',
                'default_env_vars',
                'default_ports',
                'dockerfile_template',
                'ci_template',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('stacks', function (Blueprint $table) {
            $table->jsonb('default_dependencies')->nullable();
            $table->jsonb('default_env_vars')->nullable();
            $table->jsonb('default_ports')->nullable();
            $table->jsonb('dockerfile_template')->nullable();
            $table->jsonb('ci_template')->nullable();
        });
    }
};
