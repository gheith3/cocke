<?php

use App\Models\Drink;
use App\Models\Ingredient;

describe('GET /api/v1/drinks', function () {
    it('returns paginated active drinks', function () {
        Drink::factory()->count(3)->create(['is_active' => true]);
        Drink::factory()->create(['is_active' => false]);

        $this->getJson('/api/v1/drinks')
            ->assertOk()
            ->assertJson(['success' => true, 'message' => 'Drinks retrieved'])
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'name', 'slug', 'description', 'image', 'calories', 'sugar', 'caffeine', 'is_active', 'ingredients']],
                'meta' => ['current_page', 'last_page', 'per_page', 'total', 'from', 'to'],
            ]);
    });

    it('excludes inactive drinks', function () {
        Drink::factory()->create(['is_active' => false]);

        $this->getJson('/api/v1/drinks')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    });

    it('filters drinks by search term in name', function () {
        Drink::factory()->create(['name' => 'Coca-Cola Classic', 'is_active' => true]);
        Drink::factory()->create(['name' => 'Diet Coke', 'is_active' => true]);

        $this->getJson('/api/v1/drinks?search=Classic')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Coca-Cola Classic');
    });

    it('respects per_page parameter', function () {
        Drink::factory()->count(5)->create(['is_active' => true]);

        $this->getJson('/api/v1/drinks?per_page=2')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonCount(2, 'data');
    });

    it('caps per_page at 50', function () {
        Drink::factory()->count(3)->create(['is_active' => true]);

        $this->getJson('/api/v1/drinks?per_page=100')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 50);
    });
});

describe('GET /api/v1/drinks/{id}', function () {
    it('returns a single active drink with ingredients', function () {
        $drink = Drink::factory()->create(['is_active' => true]);
        $ingredient = Ingredient::factory()->create();
        $drink->ingredients()->attach($ingredient);

        $this->getJson("/api/v1/drinks/{$drink->id}")
            ->assertOk()
            ->assertJson(['success' => true, 'message' => 'Drink retrieved'])
            ->assertJsonPath('data.id', $drink->id)
            ->assertJsonPath('data.name', $drink->name)
            ->assertJsonStructure(['data' => ['id', 'name', 'slug', 'description', 'image', 'calories', 'sugar', 'caffeine', 'is_active', 'ingredients', 'created_at', 'updated_at']]);
    });

    it('returns 404 for an inactive drink', function () {
        $drink = Drink::factory()->create(['is_active' => false]);

        $this->getJson("/api/v1/drinks/{$drink->id}")->assertStatus(404);
    });

    it('returns 404 for an unknown id', function () {
        $this->getJson('/api/v1/drinks/00000000-0000-0000-0000-000000000000')->assertStatus(404);
    });
});
