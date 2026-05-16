<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InfrastructureComponent extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'infrastructure_components';

    protected $fillable = [
        'slug',
        'name',
        'category',
        'version',
        'description',
        'docker_image',
        'default_ports',
        'default_env_vars',
        'default_volumes',
        'compose_template',
        'instructions_file',
        'metadata',
        'is_active',
        'icon',
        'color',
    ];

    protected function casts(): array
    {
        return [
            'default_ports'       => 'array',
            'default_env_vars'    => 'array',
            'default_volumes'     => 'array',
            'compose_template'    => 'array',
            'metadata'            => 'array',
            'is_active'           => 'boolean',
        ];
    }

    public function projectInfrastructure(): HasMany
    {
        return $this->hasMany(ProjectInfrastructure::class, 'infrastructure_component_id');
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_infrastructure')
            ->withPivot('alias', 'overrides', 'is_managed', 'external_provider', 'order')
            ->withTimestamps();
    }
}
