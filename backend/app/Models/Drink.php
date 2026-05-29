<?php

namespace App\Models;

use App\Traits\HasUuidWithlog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Drink extends Model
{
    use HasFactory, HasUuidWithlog, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'image',
        'calories',
        'sugar',
        'caffeine',
        'is_active',
    ];

    protected $casts = [
        'calories' => 'integer',
        'sugar' => 'integer',
        'caffeine' => 'integer',
        'is_active' => 'boolean',
    ];

    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class, 'drink_ingredient')
            ->withTimestamps();
    }
}
