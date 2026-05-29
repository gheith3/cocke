<?php

namespace App\Livewire\Website;

use App\Models\Ingredient;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Ingredients - Coca-Cola')]
class IngredientsPage extends Component
{
    public function render()
    {
        $ingredients = Ingredient::query()
            ->where('is_active', true)
            ->with('drinks')
            ->orderBy('name')
            ->get();

        return view('livewire.website.ingredients-page', compact('ingredients'));
    }
}
