<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('company_info', function (Blueprint $table) {
            $table->string('key', 255)->primary();
            $table->text('value');
            $table->string('category', 100)->nullable();
            $table->timestamps();
        });

        DB::statement("ALTER TABLE company_info ADD CONSTRAINT company_info_category_check CHECK (category IN ('mission','vision','values','services','tech_stack','process','policy'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('company_info');
    }
};
