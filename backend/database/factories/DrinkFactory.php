<?php

namespace Database\Factories;

use App\Models\Drink;
use Illuminate\Database\Eloquent\Factories\Factory;

class DrinkFactory extends Factory
{
    protected $model = Drink::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->words(3, true),
            'slug' => $this->faker->slug,
            'description' => $this->faker->paragraph,
            'image' => null,
            'calories' => $this->faker->numberBetween(0, 200),
            'sugar' => $this->faker->numberBetween(0, 50),
            'caffeine' => $this->faker->numberBetween(0, 50),
            'is_active' => true,
        ];
    }
}
