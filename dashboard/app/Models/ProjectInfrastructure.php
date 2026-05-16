<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectInfrastructure extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'project_infrastructure';

    protected $fillable = [
        'project_id',
        'infrastructure_component_id',
        'alias',
        'overrides',
        'is_managed',
        'external_provider',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'overrides' => 'array',
            'is_managed' => 'boolean',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function infrastructureComponent(): BelongsTo
    {
        return $this->belongsTo(InfrastructureComponent::class);
    }
}
