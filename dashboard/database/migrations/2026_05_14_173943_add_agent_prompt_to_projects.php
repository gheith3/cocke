<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->text('agent_prompt')->nullable()->after('production_url');
            $table->boolean('agent_prompt_locked')->default(false)->after('agent_prompt');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['agent_prompt', 'agent_prompt_locked']);
        });
    }
};
