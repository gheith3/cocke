<?php

namespace App\Models;

use App\Traits\HasUuidWithlog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ingredient extends Model
{
    use HasFactory, HasUuidWithlog, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'icon',
        'benefits',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function drinks(): BelongsToMany
    {
        return $this->belongsToMany(Drink::class, 'drink_ingredient')
            ->withTimestamps();
    }
}
