<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('role', 100);
            $table->string('department', 100)->nullable();
            $table->jsonb('skills')->default(DB::raw("'[]'::jsonb"));
            $table->string('status', 50)->default('active');
            $table->string('email')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement("ALTER TABLE employees ALTER COLUMN id SET DEFAULT gen_random_uuid()");
        DB::statement("ALTER TABLE employees ADD CONSTRAINT employees_status_check CHECK (status IN ('active','inactive','on_leave'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
