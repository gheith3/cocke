<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('drink_ingredient', function (Blueprint $table) {
            $table->foreignUuid('drink_id')->constrained('drinks')->cascadeOnDelete();
            $table->foreignUuid('ingredient_id')->constrained('ingredients')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['drink_id', 'ingredient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('drink_ingredient');
    }
};
