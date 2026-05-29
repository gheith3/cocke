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
            ->get();

        $ingredients = Ingredient::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('livewire.website.home-page', compact('drinks', 'ingredients'));
    }
}
