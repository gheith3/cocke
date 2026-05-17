<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stacks', function (Blueprint $table) {
            $table->string('instructions_url', 500)->nullable()->after('template_repo_subpath');
        });

        // Backfill existing rows with placeholder so we can enforce NOT NULL
        DB::statement("UPDATE stacks SET instructions_url = CONCAT('https://raw.githubusercontent.com/CHANGE_ME/', slug, '/main/use-instructions.md') WHERE instructions_url IS NULL");

        Schema::table('stacks', function (Blueprint $table) {
            $table->string('instructions_url', 500)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('stacks', function (Blueprint $table) {
            $table->dropColumn('instructions_url');
        });
    }
};
