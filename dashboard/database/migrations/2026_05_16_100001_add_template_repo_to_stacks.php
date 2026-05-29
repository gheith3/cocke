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
            $table->string('template_repo_url', 500)->nullable()->after('instructions_file');
            $table->string('template_repo_branch', 100)->default('main')->after('template_repo_url');
            $table->string('template_repo_subpath', 200)->nullable()->after('template_repo_branch');
        });

        // Backfill any existing rows with placeholder so we can enforce NOT NULL
        DB::statement("UPDATE stacks SET template_repo_url = CONCAT('https://github.com/CHANGE_ME/', slug) WHERE template_repo_url IS NULL");

        Schema::table('stacks', function (Blueprint $table) {
            $table->string('template_repo_url', 500)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('stacks', function (Blueprint $table) {
            $table->dropColumn([
                'template_repo_url',
                'template_repo_branch',
                'template_repo_subpath',
            ]);
        });
    }
};
