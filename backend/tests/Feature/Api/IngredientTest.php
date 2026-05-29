<?php

use App\Models\Ingredient;

describe('GET /api/v1/ingredients', function () {
    it('returns paginated active ingredients', function () {
        Ingredient::factory()->count(3)->create(['is_active' => true]);
        Ingredient::factory()->create(['is_active' => false]);

        $this->getJson('/api/v1/ingredients')
            ->assertOk()
            ->assertJson(['success' => true, 'message' => 'Ingredients retrieved'])
            ->assertJsonCount(3, 'data')
            ->assertJsonStructure([
                'data' => [['id', 'name', 'slug', 'description', 'icon', 'benefits', 'is_active', 'drinks']],
                'meta' => ['current_page', 'last_page', 'per_page', 'total', 'from', 'to'],
            ]);
    });

    it('excludes inactive ingredients', function () {
        Ingredient::factory()->create(['is_active' => false]);

        $this->getJson('/api/v1/ingredients')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    });

    it('filters ingredients by search term in name', function () {
        Ingredient::factory()->create(['name' => 'Carbonated Water', 'is_active' => true]);
        Ingredient::factory()->create(['name' => 'Caramel Color', 'is_active' => true]);

        $this->getJson('/api/v1/ingredients?search=Water')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Carbonated Water');
    });

    it('respects per_page parameter', function () {
        Ingredient::factory()->count(5)->create(['is_active' => true]);

        $this->getJson('/api/v1/ingredients?per_page=2')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonCount(2, 'data');
    });
});
