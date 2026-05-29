<?php

namespace App\Livewire\Website;

use App\Models\Drink;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Our Drinks - Coca-Cola')]
class DrinksPage extends Component
{
    public function render()
    {
        $drinks = Drink::query()
            ->where('is_active', true)
            ->with('ingredients')
            ->orderBy('name')
            ->get();

        return view('livewire.website.drinks-page', compact('drinks'));
    }
}
