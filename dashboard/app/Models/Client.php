<?php

namespace App\Models;

use App\Enums\ClientStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $fillable = [
        'name', 'industry', 'status', 'contact_email',
        'contact_phone', 'contract_value', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'status'         => ClientStatus::class,
            'contract_value' => 'decimal:2',
            'created_at'     => 'datetime',
            'updated_at'     => 'datetime',
        ];
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', ClientStatus::Active->value);
    }

    public function scopeProspects($query)
    {
        return $query->where('status', ClientStatus::Prospect->value);
    }
}
