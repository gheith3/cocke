<?php

namespace Database\Seeders;

use App\Models\Drink;
use App\Models\Ingredient;
use Illuminate\Database\Seeder;

class DrinkSeeder extends Seeder
{
    public function run(): void
    {
        $ingredients = [
            ['name' => 'Carbonated Water', 'slug' => 'carbonated-water', 'description' => 'Purified water infused with carbon dioxide for refreshing fizz.', 'benefits' => 'Hydrates the body and provides a refreshing sensation.'],
            ['name' => 'Caramel Color', 'slug' => 'caramel-color', 'description' => 'Natural coloring derived from caramelized sugar.', 'benefits' => 'Provides the iconic dark color without artificial dyes.'],
            ['name' => 'Phosphoric Acid', 'slug' => 'phosphoric-acid', 'description' => 'A food-grade acid that adds tartness.', 'benefits' => 'Enhances flavor profile and acts as a preservative.'],
            ['name' => 'Natural Flavors', 'slug' => 'natural-flavors', 'description' => 'A proprietary blend of natural flavor extracts.', 'benefits' => 'Creates the unique and recognizable taste.'],
            ['name' => 'Caffeine', 'slug' => 'caffeine', 'description' => 'A natural stimulant found in coffee beans and tea leaves.', 'benefits' => 'Helps improve alertness and reduce fatigue.'],
            ['name' => 'Sugar', 'slug' => 'sugar', 'description' => 'Pure cane sugar for sweetness.', 'benefits' => 'Provides quick energy and enhances taste.'],
            ['name' => 'Citric Acid', 'slug' => 'citric-acid', 'description' => 'A natural acid found in citrus fruits.', 'benefits' => 'Adds a tangy flavor and helps preserve freshness.'],
            ['name' => 'Stevia Extract', 'slug' => 'stevia-extract', 'description' => 'A natural, zero-calorie sweetener from the stevia plant.', 'benefits' => 'Sweetens without adding calories.'],
        ];

        $createdIngredients = [];
        foreach ($ingredients as $ingredientData) {
            $createdIngredients[] = Ingredient::factory()->create($ingredientData);
        }

        $drinks = [
            [
                'name' => 'Coca-Cola Classic',
                'slug' => 'coca-cola-classic',
                'description' => 'The original and iconic cola drink loved worldwide for over 130 years.',
                'calories' => 140,
                'sugar' => 39,
                'caffeine' => 34,
                'ingredients' => [0, 1, 2, 3, 4, 5],
            ],
            [
                'name' => 'Coca-Cola Zero Sugar',
                'slug' => 'coca-cola-zero-sugar',
                'description' => 'All the great taste of Coca-Cola with zero sugar and zero calories.',
                'calories' => 0,
                'sugar' => 0,
                'caffeine' => 34,
                'ingredients' => [0, 1, 2, 3, 4, 7],
            ],
            [
                'name' => 'Diet Coke',
                'slug' => 'diet-coke',
                'description' => 'A lighter cola experience with a crisp, clean taste.',
                'calories' => 0,
                'sugar' => 0,
                'caffeine' => 46,
                'ingredients' => [0, 1, 2, 3, 4, 7],
            ],
            [
                'name' => 'Coca-Cola Cherry',
                'slug' => 'coca-cola-cherry',
                'description' => 'The classic Coca-Cola taste with a burst of cherry flavor.',
                'calories' => 150,
                'sugar' => 42,
                'caffeine' => 34,
                'ingredients' => [0, 1, 2, 3, 4, 5, 6],
            ],
            [
                'name' => 'Coca-Cola Vanilla',
                'slug' => 'coca-cola-vanilla',
                'description' => 'Smooth vanilla flavor blended with the classic cola taste.',
                'calories' => 150,
                'sugar' => 42,
                'caffeine' => 34,
                'ingredients' => [0, 1, 2, 3, 4, 5, 6],
            ],
        ];

        foreach ($drinks as $drinkData) {
            $ingredientIds = [];
            foreach ($drinkData['ingredients'] as $index) {
                $ingredientIds[] = $createdIngredients[$index]->id;
            }
            unset($drinkData['ingredients']);

            $drink = Drink::factory()->create($drinkData);
            $drink->ingredients()->attach($ingredientIds);
        }
    }
}
