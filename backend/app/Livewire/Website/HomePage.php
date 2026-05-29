<?php

namespace App\Livewire\Website;

use App\Models\Drink;
use App\Models\Ingredient;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Coca-Cola - Refresh the World')]
class HomePage extends Component
{
    public function render()
    {
        $drinks = Drink::query()
            ->where('is_active', true)
            ->with('ingredients')
            ->orderBy('name')
            ->take(4)
            ->get();

        $ingredients = Ingredient::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->take(6)
            ->get();

        $stats = [
            ['value' => '130+', 'label' => 'Years of Refreshment'],
            ['value' => '200+', 'label' => 'Countries Served'],
            ['value' => '1.9B', 'label' => 'Servings Daily'],
            ['value' => '500+', 'label' => 'Brands Worldwide'],
        ];

        return view('livewire.website.home-page', compact('drinks', 'ingredients', 'stats'));
    }
}
