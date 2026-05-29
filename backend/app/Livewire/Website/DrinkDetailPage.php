<?php

namespace App\Livewire\Website;

use App\Models\Drink;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
class DrinkDetailPage extends Component
{
    public Drink $drink;

    public function mount(string $slug): void
    {
        $this->drink = Drink::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with('ingredients')
            ->firstOrFail();
    }

    public function render()
    {
        return view('livewire.website.drink-detail-page')
            ->title($this->drink->name . ' - Coca-Cola');
    }
}
