<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\DrinkController;
use App\Http\Controllers\Api\IngredientController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // ─── Auth ──────────────────────────────────────────────────────────────
    Route::prefix('auth')->group(function () {
        Route::middleware('throttle:5,1')->group(function () {
            Route::post('/register', [AuthController::class, 'register']);
            Route::post('/login',    [AuthController::class, 'login']);
        });

        Route::post('/refresh', [AuthController::class, 'refresh'])
            ->middleware('throttle:10,1');

        Route::middleware(['auth:api', 'throttle:30,1'])->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me',      [AuthController::class, 'me']);
        });
    });

    // ─── Drinks (public) ───────────────────────────────────────────────────
    Route::middleware('throttle:60,1')->group(function () {
        Route::get('/drinks',     [DrinkController::class, 'index']);
        Route::get('/drinks/{id}', [DrinkController::class, 'show']);
    });

    // ─── Ingredients (public) ──────────────────────────────────────────────
    Route::get('/ingredients', [IngredientController::class, 'index'])
        ->middleware('throttle:60,1');

    // ─── Contact ───────────────────────────────────────────────────────────
    Route::post('/contact', [ContactController::class, 'store'])
        ->middleware('throttle:10,1');
});
