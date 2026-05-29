<?php

use App\Livewire\Website\HomePage;
use App\Livewire\Website\DrinksPage;
use App\Livewire\Website\DrinkDetailPage;
use App\Livewire\Website\IngredientsPage;
use App\Livewire\Website\ContactPage;
use Illuminate\Support\Facades\Route;

Route::get('/', HomePage::class)->name('home');
Route::get('/drinks', DrinksPage::class)->name('drinks');
Route::get('/drinks/{slug}', DrinkDetailPage::class)->name('drink.detail');
Route::get('/ingredients', IngredientsPage::class)->name('ingredients');
Route::get('/contact', ContactPage::class)->name('contact');
