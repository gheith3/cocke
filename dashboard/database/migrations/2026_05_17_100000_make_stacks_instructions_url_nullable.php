<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Make `instructions_url` nullable. Instructions are now read from the cloned
 * template repo itself (via `instructions_file`), so the remote URL is optional
 * legacy metadata kept only for reference.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stacks', function (Blueprint $table) {
            $table->string('instructions_url', 500)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('stacks', function (Blueprint $table) {
            $table->string('instructions_url', 500)->nullable(false)->change();
        });
    }
};
