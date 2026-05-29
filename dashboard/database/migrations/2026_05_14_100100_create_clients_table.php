<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('industry', 100)->nullable();
            $table->string('status', 50)->default('active');
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 50)->nullable();
            $table->decimal('contract_value', 14, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        DB::statement("ALTER TABLE clients ALTER COLUMN id SET DEFAULT gen_random_uuid()");
        DB::statement("ALTER TABLE clients ADD CONSTRAINT clients_status_check CHECK (status IN ('active','inactive','prospect','churned'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
